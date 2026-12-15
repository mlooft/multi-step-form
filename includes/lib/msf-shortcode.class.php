<?php

if (!defined('ABSPATH')) {
	exit;
}

class Mondula_Form_Wizard_Shortcode {

	const CODE_OLD = 'wizard';
	const CODE = 'multi-step-form';

	private $_parent;
	private $_token;
	private $_wizard_service;
	private $_id;

	public function __construct(Mondula_Form_Wizard $parent, $token, Mondula_Form_Wizard_Wizard_Service $wizard_service) {
		$this->_parent = $parent;
		$this->_token = $token;
		$this->_wizard_service = $wizard_service;

		add_shortcode(self::CODE_OLD, array($this, 'handler'));
		add_shortcode(self::CODE, array($this, 'handler'));
		multi_step_form_block_init(array($this, 'handler'));

		add_action('wp_ajax_fw_send_email', array($this, 'fw_send_email'));
		add_action('wp_ajax_nopriv_fw_send_email', array($this, 'fw_send_email'));

		add_action('wp_ajax_fw_upload_file', array($this, 'fw_upload_file'));
		add_action('wp_ajax_nopriv_fw_upload_file', array($this, 'fw_upload_file'));

		add_action('wp_ajax_fw_delete_files', array($this, 'fw_delete_files'));
		add_action('wp_ajax_nopriv_fw_delete_files', array($this, 'fw_delete_files'));
	}

	public function get_wizard($id) {
		return $this->_wizard_service->get_by_id($id);
	}

	/**
	*  Queries the Database, gets and unserializes entries. Triggers rendering.
	**/
	public function handler($atts) {
		wp_enqueue_style($this->_token . '-vendor');
		wp_enqueue_style($this->_token . '-frontend');
		
		wp_enqueue_script($this->_token . '-vendor');
		wp_enqueue_script($this->_token . '-frontend');

		if (!isset($atts['id'])) {
			return;
		}

		// The id ends up in the rendered markup, so only accept a plain positive
		// integer. Anything else (e.g. "1 onmouseover=...") would still match a form
		// via the %d lookup and then be printed verbatim.
		$id = is_scalar($atts['id']) ? trim((string) $atts['id']) : '';
		if (!ctype_digit($id) || absint($id) === 0) {
			return "<b>Form ID not found!</b>";
		}
		$id = absint($id);

		$wizard = $this->get_wizard($id);
		if ($wizard) {
			return $wizard->render($id);
		} else {
			return "<b>Form ID not found!</b>";
		}
	}

	/**
	 * AJAX action called by wp_ajax_fw_delete_files. Deletes temporary uploads
	 * when a visitor replaces a file or leaves the form without submitting.
	 *
	 * Only references returned by fw_upload_file() are accepted. Each of them
	 * contains an unguessable per-upload token, so a visitor can only delete
	 * files they uploaded themselves.
	 **/
	public function fw_delete_files() {
		if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'my_action_nonce')) {
			wp_send_json_error('Nonce verification failed');
			return;
		}

		$filenames = isset($_POST['filenames']) ? (array) wp_unslash($_POST['filenames']) : array();
		$filepaths = self::resolve_temp_files($filenames);
		if (count($filepaths) != 0) {
			$this->delete_files($filepaths);
		}
		wp_send_json_success();
	}

	/**
	 * Deletes temporary uploads together with their (then empty) token directory.
	 **/
	private function delete_files($filepaths) {
		foreach ($filepaths as $filepath) {
			wp_delete_file($filepath);
			@rmdir(dirname($filepath));
		}
	}

	/**
	 * Absolute path of the directory temporary uploads are stored in.
	 **/
	public static function temp_dir() {
		$upload_dir = wp_upload_dir(null, false);
		return $upload_dir['basedir'] . '/msf-temp';
	}

	/**
	 * Maps references sent by the client ("<token>/<filename>", as returned by
	 * fw_upload_file()) to absolute paths of existing temporary uploads.
	 * Anything else - plain file names, path traversal, unknown tokens - is dropped.
	 **/
	public static function resolve_temp_files($refs) {
		$paths = array();
		foreach ((array) $refs as $ref) {
			if (!is_string($ref) || !preg_match('#^([A-Za-z0-9]{32})/([^/\\\\]+)$#', $ref, $m)) {
				continue;
			}
			$name = sanitize_file_name($m[2]);
			if ($name === '' || $name !== $m[2]) {
				continue;
			}
			$path = self::temp_dir() . '/' . $m[1] . '/' . $name;
			if (is_file($path)) {
				$paths[] = $path;
			}
		}
		return array_values(array_unique($paths));
	}

	/**
	 * AJAX action called by wp_ajax_fw_upload_file.
	 * Temporarily upload a file to wp-content/uploads/msf-temp directory.
	 * The file remains on the server until the form is submitted by the client.
	 **/
	public function fw_upload_file() {
		// Keep nonce verification
		if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'my_action_nonce')) {
			wp_send_json_error('Nonce verification failed');
			return;
		}

		$id = isset($_POST['id']) ? intval($_POST['id']) : '';
		
		// Get and decode form JSON
		$form_data = json_decode($this->_wizard_service->get_as_json($id), true);
		
		// Check if form contains file upload field
		$has_file_upload = false;
		if (isset($form_data['wizard']['steps'])) {
			foreach ($form_data['wizard']['steps'] as $step) {
				if (isset($step['parts'])) {
					foreach ($step['parts'] as $part) {
						if (isset($part['blocks'])) {
							foreach ($part['blocks'] as $block) {
								if (isset($block['type']) && $block['type'] === 'file') {
									$has_file_upload = true;
									break 3;  // Exit all loops once we find a file upload
								}
							}
						}
					}
				}
			}
		}

		if (!$has_file_upload) {
			wp_send_json_error('This form does not contain a file upload field');
			return;
		}

		if (empty($_FILES)) {
			wp_send_json_error('No files were uploaded');
			return;
		}

		// This endpoint is reachable by unauthenticated visitors, so constrain what
		// it accepts to curb file-hosting abuse and resource exhaustion.
		$max_files = apply_filters('multi-step-form/max-upload-files', 10);
		if (count($_FILES) > $max_files) {
			wp_send_json_error('Too many files');
			return;
		}

		// Restrict accepted file types to a safe whitelist and cap the size. Both are
		// filterable so a site can widen them when a form legitimately needs to.
		$allowed_mimes = apply_filters('multi-step-form/allowed-upload-mimes', array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'gif'          => 'image/gif',
			'png'          => 'image/png',
			'pdf'          => 'application/pdf',
			'doc'          => 'application/msword',
			'docx'         => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'xls'          => 'application/vnd.ms-excel',
			'xlsx'         => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			'ppt'          => 'application/vnd.ms-powerpoint',
			'pptx'         => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
			'txt'          => 'text/plain',
			'csv'          => 'text/csv',
			'zip'          => 'application/zip',
		));
		$max_size = apply_filters('multi-step-form/max-upload-size', wp_max_upload_size());

		$upload_overrides = array(
			'test_form' => false,
			'mimes'     => $allowed_mimes,
		);

		// Every upload request gets its own directory named after a random token.
		// The token is handed back to the uploader only, and fw_send_email() /
		// fw_delete_files() accept nothing but "<token>/<filename>" references, so
		// other visitors cannot attach or delete files they did not upload.
		$token = wp_generate_password(32, false, false);
		$temp_dir = self::temp_dir();
		if (wp_mkdir_p($temp_dir) && !file_exists($temp_dir . '/index.php')) {
			@file_put_contents($temp_dir . '/index.php', "<?php\n// Silence is golden.\n");
		}
		$change_upload_dir = function ($dirs) use ($token) {
			$dirs['subdir'] = '/msf-temp/' . $token;
			$dirs['path'] = $dirs['basedir'] . '/msf-temp/' . $token;
			$dirs['url'] = $dirs['baseurl'] . '/msf-temp/' . $token;
			return $dirs;
		};
		add_filter('upload_dir', $change_upload_dir);

		$uploaded_files = array();
		$response = array();
		$response['filenames'] = array();

		foreach ($_FILES as $file) {
			if ($max_size && isset($file['size']) && $file['size'] > $max_size) {
				$response['error'] = __('File exceeds the maximum allowed size', 'multi-step-form');
				continue;
			}
			$uploaded_file = wp_handle_upload($file, $upload_overrides);
			if (!isset($uploaded_file['error'])) {
				array_push($uploaded_files,  $uploaded_file);
			} else {
				$response['error'] = $uploaded_file['error'];
			}
		}

		if (!isset($response['error']) && count($uploaded_files) === count($_FILES)) {
			$response['success'] = true;
			foreach ($uploaded_files as $file) {
				array_push($response['filenames'], $token . '/' . basename($file['file']));
			}
		} else {
			$response['success'] = false;
		}
		echo json_encode($response);
		remove_filter('upload_dir', $change_upload_dir);
		wp_die();
	}

	private function sanitize_user_reg(&$reg) {
		foreach ($reg as $key => &$value) {
			switch ($key) {
				case 'username':
					$value = sanitize_user($value);
					break;
				case 'email':
					$value = sanitize_email($value);
					break;
				case 'password':
				case 'firstname':
				case 'lastname':
					$value = sanitize_text_field($value);
					break;
				case 'website':
					$value = esc_url($value);
					break;
				case 'bio':
					$value = sanitize_textarea_field($value);
					break;
				default:
					unset($reg[$ke]); // Avoid injected fields
					break;
			}
		}
		return $reg;
	}

	private function sanitize_data(&$data) {
		foreach ($data as $section => &$fields) {
			foreach ($fields as &$field) {
				foreach ($field as $key => &$value) {
					if (is_email($value)) {
						$value = sanitize_email($value);
					} else {
						$value = sanitize_textarea_field($value);
					}

					$sanitizedKey = sanitize_text_field($key);
					if ($sanitizedKey !== $key) {
						$field[$sanitizedKey] = $value;
						unset($field[$key]);
					}
				}
			}

			$sanitizedSection = sanitize_text_field($section);
			if ($sanitizedSection != $section) {
				$data[$sanitizedSection] = $fields;
				unset($data[$section]);
			}
		}
		return $data;
	}

	/**
	 * Verifies that the user is a human.
	 * Makes a request to Google Recaptcha API v3.
	 */
	private function verifyCaptcha() {
		$token = isset($_POST['recaptchaToken']) ? trim($_POST['recaptchaToken']) : '';

		if (empty($token)) {
			return false;
		}

		$secret = Mondula_Form_Wizard_Wizard::fw_get_option('recaptcha_secretkey' ,'fw_settings_captcha', '');

		$remote = wp_remote_post(
			esc_url_raw('https://www.google.com/recaptcha/api/siteverify'), 
			array(
				'body' => array(
					'secret' => $secret,
					'response' => $token,
				)
			)
		);

		if (wp_remote_retrieve_response_code($remote) != 200) {
			return false;
		}

		$remote_data = json_decode(wp_remote_retrieve_body($remote), true);

		return isset($remote_data['success']) ? $remote_data['success'] : false;
	}

	public function fw_send_email() {
		$id    = isset($_POST['id']) && intval($_POST['id']) ? intval($_POST['id']) : '';
		$data  = isset($_POST['fw_data']) ? $this->sanitize_data($_POST['fw_data']) : array();
		$reg   = isset($_POST['reg']) ? $this->sanitize_user_reg($_POST['reg']) : array();
		$files = isset($_POST['attachments']) ? (array) wp_unslash($_POST['attachments']) : array();

		if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'my_action_nonce')) {
			wp_send_json_error('Nonce verification failed');
			return;
		}

		$wizard = $this->get_wizard($id);
		if ($wizard === null) {
			wp_send_json_error('Nonexistent wizard!');
			return;
		}

		$use_captcha = Mondula_Form_Wizard_Wizard::fw_get_option('recaptcha_enable' ,'fw_settings_captcha') === 'on';

		if ($use_captcha) {
			if (!$this->verifyCaptcha()) {
				wp_send_json_error('Captcha not verified.');
				return;
			}
		}

		/* Save hook */
		do_action('multi-step-form/save', $id, $data, $wizard);

		/* Register user */
		if (!empty($reg)) {
			do_action('multi-step-form/register', $reg, $data, $id);
		}

		$send_mail = apply_filters('multi-step-form/send_mail', true, $id, $data, $wizard);
		$attachments = self::resolve_temp_files($files);

		/* Send email */
		if ($send_mail)
		{
			$results = $wizard->send_mail($data, $attachments);
			$mail_success = $results['mail'];
			$mail_copy_success = $results['usercopy'];
		} else {
			$mail_success = true;
			$mail_copy_success = true;
		}

		// Delete the temporary files once they were sent. If sending failed they
		// are kept, so the visitor can submit the form again.
		if ($mail_success) {
			$this->delete_files($attachments);
		}

		if ($mail_success && $mail_copy_success) {
			wp_send_json_success();
		} else if ($mail_copy_success) {
			wp_send_json_error('Could not send the mail with the data to anybody.');
		} else {
			wp_send_json_error('Could not send the mail copy to the user.');
		}
	}
}

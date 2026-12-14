<?php

/**
 * fw_send_email() / fw_delete_files() are reachable without login. They may only
 * attach and delete temporary uploads the requester uploaded themselves, i.e. files
 * referenced as "<token>/<filename>" with the token handed out by fw_upload_file().
 */
class Test_Msf_Lib_Attachments extends WP_Ajax_UnitTestCase {

	private $created = array();

	public function setUp() {
		parent::setUp();

		// route the AJAX actions to a shortcode instance backed by a stub wizard service
		foreach (array('fw_send_email', 'fw_delete_files', 'fw_upload_file') as $action) {
			remove_all_actions('wp_ajax_' . $action);
			remove_all_actions('wp_ajax_nopriv_' . $action);
		}
		$registry = WP_Block_Type_Registry::get_instance();
		if ($registry->is_registered('multi-step-form/msf')) {
			$registry->unregister('multi-step-form/msf'); // re-registered by the constructor
		}
		new Mondula_Form_Wizard_Shortcode(Mondula_Form_Wizard(), 'mondula-form-wizard', new Test_Msf_Stub_Wizard_Service());

		reset_phpmailer_instance();
		$_POST = array();
	}

	public function tearDown() {
		foreach (array_reverse($this->created) as $path) {
			is_dir($path) ? @rmdir($path) : @unlink($path);
		}
		parent::tearDown();
	}

	private function temp_file($relative) {
		$dir = Mondula_Form_Wizard_Shortcode::temp_dir();
		$path = $dir . '/' . $relative;
		if (!is_dir(dirname($path))) {
			wp_mkdir_p(dirname($path));
			$this->created[] = dirname($path);
		}
		file_put_contents($path, 'content of ' . $relative);
		$this->created[] = $path;
		return $path;
	}

	private function token() {
		return wp_generate_password(32, false, false);
	}

	private function ajax($action, $post) {
		$_POST = array_merge(array('nonce' => wp_create_nonce('my_action_nonce')), $post);
		try {
			$this->_handleAjax($action);
		} catch (WPAjaxDieContinueException $e) {
		} catch (WPAjaxDieStopException $e) {
		}
		return json_decode($this->_last_response, true);
	}

	private function send($attachments) {
		return $this->ajax('fw_send_email', array(
			'id' => '1',
			'fw_data' => array(),
			'attachments' => $attachments,
		));
	}

	private function attached_files() {
		return array_map(function ($a) {
			return $a[0];
		}, tests_retrieve_phpmailer_instance()->getAttachments());
	}

	function test_resolve_accepts_only_token_references() {
		$token = $this->token();
		$own = $this->temp_file($token . '/cv.pdf');
		$this->temp_file('cv.pdf');

		$this->assertEquals(array($own), Mondula_Form_Wizard_Shortcode::resolve_temp_files(array(
			$token . '/cv.pdf',
			'cv.pdf',                                // plain name (pre-1.7.31 client)
			$this->token() . '/cv.pdf',              // unknown token
			$token . '/../cv.pdf',                   // traversal
			$token . '/sub/cv.pdf',
			'../' . $token . '/cv.pdf',
			substr($token, 1) . '/cv.pdf',           // token too short
			array($token . '/cv.pdf'),               // not a string
		)));
	}

	function test_send_email_cannot_attach_or_delete_foreign_upload() {
		$token = $this->token();
		$victim = $this->temp_file($token . '/cv-secret.pdf');
		$legacy = $this->temp_file('cv-secret.pdf');

		$resp = $this->send(array('cv-secret.pdf', 'x/cv-secret.pdf', $this->token() . '/cv-secret.pdf'));

		$this->assertTrue($resp['success']);
		$this->assertEquals(array(), $this->attached_files());
		$this->assertFileExists($victim);
		$this->assertFileExists($legacy);
	}

	function test_send_email_attaches_and_deletes_own_upload() {
		$token = $this->token();
		$own = $this->temp_file($token . '/cv.pdf');

		$resp = $this->send(array($token . '/cv.pdf'));

		$this->assertTrue($resp['success']);
		$this->assertEquals(array($own), $this->attached_files());
		$this->assertFileNotExists($own);
		$this->assertDirectoryNotExists(dirname($own));
	}

	function test_send_email_keeps_upload_when_mail_fails() {
		$token = $this->token();
		$own = $this->temp_file($token . '/cv.pdf');
		add_filter('pre_wp_mail', '__return_false');

		$resp = $this->send(array($token . '/cv.pdf'));

		$this->assertFalse($resp['success']);
		$this->assertFileExists($own);
	}

	function test_send_email_with_mail_disabled_by_filter() {
		$token = $this->token();
		$own = $this->temp_file($token . '/cv.pdf');
		add_filter('multi-step-form/send_mail', '__return_false');

		$resp = $this->send(array($token . '/cv.pdf'));

		$this->assertTrue($resp['success']);
		$this->assertFileNotExists($own);
	}

	function test_delete_files_requires_nonce() {
		$token = $this->token();
		$own = $this->temp_file($token . '/cv.pdf');

		$resp = $this->ajax('fw_delete_files', array('nonce' => 'invalid', 'filenames' => array($token . '/cv.pdf')));

		$this->assertFalse($resp['success']);
		$this->assertFileExists($own);
	}

	function test_delete_files_deletes_only_own_upload() {
		$token = $this->token();
		$own = $this->temp_file($token . '/cv.pdf');
		$other = $this->temp_file($this->token() . '/cv.pdf');
		$legacy = $this->temp_file('cv.pdf');

		$resp = $this->ajax('fw_delete_files', array('filenames' => array($token . '/cv.pdf', 'cv.pdf')));

		$this->assertTrue($resp['success']);
		$this->assertFileNotExists($own);
		$this->assertFileExists($other);
		$this->assertFileExists($legacy);
	}
}

/**
 * Serves a minimal wizard without touching the database.
 */
class Test_Msf_Stub_Wizard_Service extends Mondula_Form_Wizard_Wizard_Service {

	public function __construct() {
	}

	public function get_by_id($id) {
		return Mondula_Form_Wizard_Wizard::from_aa(array(
			'title' => 'Upload form',
			'steps' => array(
				array(
					'title' => 'Step 1',
					'headline' => '',
					'copy_text' => '',
					'parts' => array(
						array(
							'title' => 'Part 1',
							'blocks' => array(
								array('type' => 'file', 'label' => 'CV', 'required' => 'false', 'multi' => 'false'),
							),
						),
					),
				),
			),
			'settings' => array(
				'thankyou' => '',
				'to' => 'office@example.com',
				'frommail' => 'noreply@example.com',
				'fromname' => 'Example',
				'subject' => 'Submission',
				'header' => '',
				'headers' => '',
				'replyto' => '',
				'usercopy' => '',
				'optin' => 'no-optin',
				'optin_success' => '',
				'replacements' => 'off',
			),
		), '1.7.31', '1.7.31');
	}
}

<?php

/**
 * The "id" attribute of [multi-step-form] / [wizard] / the block is set by post
 * authors (Contributor+). It must never reach the rendered markup unescaped.
 */
class Test_Msf_Lib_Shortcode extends WP_UnitTestCase {

	private $shortcode;

	public function setUp() {
		parent::setUp();

		$registry = WP_Block_Type_Registry::get_instance();
		if ($registry->is_registered('multi-step-form/msf')) {
			$registry->unregister('multi-step-form/msf'); // re-registered by the constructor
		}
		$this->shortcode = new Mondula_Form_Wizard_Shortcode(Mondula_Form_Wizard(), 'mondula-form-wizard', new Test_Msf_Shortcode_Stub_Wizard_Service());
	}

	function test_renders_form_for_numeric_id() {
		$html = $this->shortcode->handler(array('id' => '7'));
		$this->assertContains('data-wizardid="7"', $html);
		$this->assertContains('data-blockId="7"', $html);
	}

	function test_renders_form_for_integer_id() {
		$html = $this->shortcode->handler(array('id' => 7));
		$this->assertContains('data-wizardid="7"', $html);
	}

	function test_rejects_id_with_injected_markup() {
		$payloads = array(
			'1" onmouseover="alert(1)',
			"1' autofocus onfocus=alert(1) x='",
			'1"><script>alert(1)</script>',
			'1 onmouseover=alert(1)',
			'-1',
			'0',
			'abc',
			'',
		);
		foreach ($payloads as $payload) {
			// a quote in the payload may end the attribute early, so the shortcode
			// parser can legitimately yield id="1" here; the payload must not leak
			$html = do_shortcode('[multi-step-form id=\'' . $payload . '\']');
			$this->assertNotContains('alert(1)', $html, $payload);

			$html = $this->shortcode->handler(array('id' => $payload));
			$this->assertNotContains('alert(1)', $html, $payload);
			$this->assertNotContains('data-wizardid', $html, $payload);
		}
	}

	function test_rejects_non_scalar_id() {
		$html = $this->shortcode->handler(array('id' => array('1')));
		$this->assertNotContains('data-wizardid', $html);
	}
}

/**
 * Mirrors the real repository lookup (WHERE id = %d): any id that casts to a
 * positive integer finds a form, which is exactly what made the injection work.
 */
class Test_Msf_Shortcode_Stub_Wizard_Service extends Mondula_Form_Wizard_Wizard_Service {

	public function __construct() {
	}

	public function get_by_id($id) {
		if (intval($id) <= 0) {
			return null;
		}
		return Mondula_Form_Wizard_Wizard::from_aa(array(
			'title' => 'Form',
			'steps' => array(
				array(
					'title' => 'Step 1',
					'headline' => '',
					'copy_text' => '',
					'parts' => array(
						array(
							'title' => 'Part 1',
							'blocks' => array(
								array('type' => 'text', 'label' => 'Name', 'required' => 'false'),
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
			),
		), '1.7.31', '1.7.31');
	}
}

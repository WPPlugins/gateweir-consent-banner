<?php
/**
 * Google Consent Mode v2 integration for GateWeir Consent Banner.
 *
 * Outputs the default-denied consent initialization script at wp_head priority 1
 * so it always executes before Google Tag Manager or Google Analytics 4.
 *
 * @package GateWeir_Consent_Banner
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CVWP_GCM
 */
class CVWP_GCM {

	/**
	 * Registers the wp_head hook at priority 1.
	 *
	 * @return void
	 */
	public function init() {
		if ( is_admin() ) {
			return;
		}

		add_action( 'wp_head', array( $this, 'render_default_consent' ), 1 );
	}

	/**
	 * Prints the Google Consent Mode v2 default-denied script tag.
	 *
	 * @return void
	 */
	public function render_default_consent() {
		$settings = cvwp_get_settings();

		if ( empty( $settings['enable_gcm'] ) ) {
			return;
		}

		if ( ! cvwp_should_render_banner( $settings ) ) {
			return;
		}

		$script = implode(
			"\n",
			array(
				'window.dataLayer = window.dataLayer || [];',
				'function gtag(){dataLayer.push(arguments);}',
				"gtag('consent', 'default', {",
				"\tad_storage: 'denied',",
				"\tanalytics_storage: 'denied',",
				"\tad_user_data: 'denied',",
				"\tad_personalization: 'denied',",
				"\twait_for_update: 500",
				'});',
			)
		);

		if ( function_exists( 'wp_print_inline_script_tag' ) ) {
			wp_print_inline_script_tag(
				$script,
				array(
					'id'               => 'cvwp-gcm-default',
					'data-cvwp-exempt' => '1',
				)
			);
			return;
		}

		echo "\n<script id=\"cvwp-gcm-default\" data-cvwp-exempt=\"1\">\n";
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static constant inline consent initialization script.
		echo $script . "\n";
		echo "</script>\n";
	}
}

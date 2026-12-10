<?php
/**
 * Plugin Name: GateWeir Consent Banner
 * Plugin URI: https://clearstacktools.pages.dev/wp-gdpr-blocker
 * Description: Zero-bloat GDPR cookie consent banner, pre-consent script blocker, and Google Consent Mode v2 integration.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Francisc Pap
 * Author URI: https://clearstacktools.pages.dev
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gateweir-consent-banner
 *
 * @package GateWeir_Consent_Banner
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CVWP_VERSION', '1.0.0' );
define( 'CVWP_PLUGIN_FILE', __FILE__ );
define( 'CVWP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CVWP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CVWP_OPTION_KEY', 'cvwp_settings' );

/**
 * Returns default plugin settings.
 *
 * @return array<string, mixed>
 */
function cvwp_get_default_settings() {
	return array(
		'banner_title'              => __( 'We value your privacy', 'gateweir-consent-banner' ),
		'banner_description'        => __( 'We use cookies to support essential site features, understand traffic with analytics, and measure marketing. Choose to reject non-essential cookies, customize categories, or accept all.', 'gateweir-consent-banner' ),
		'btn_reject'                => __( 'Reject All', 'gateweir-consent-banner' ),
		'btn_customize'             => __( 'Customize', 'gateweir-consent-banner' ),
		'btn_accept'                => __( 'Accept All', 'gateweir-consent-banner' ),
		'btn_save'                  => __( 'Save Preferences', 'gateweir-consent-banner' ),
		'btn_revisit'               => __( 'Cookie Settings', 'gateweir-consent-banner' ),
		'cat_necessary_label'       => __( 'Necessary', 'gateweir-consent-banner' ),
		'cat_necessary_desc'        => __( 'Essential cookies required for core website functionality and security.', 'gateweir-consent-banner' ),
		'cat_analytics_label'       => __( 'Analytics', 'gateweir-consent-banner' ),
		'cat_analytics_desc'        => __( 'Helps us understand how visitors interact with the website.', 'gateweir-consent-banner' ),
		'cat_marketing_label'       => __( 'Marketing', 'gateweir-consent-banner' ),
		'cat_marketing_desc'        => __( 'Used to measure advertising performance and campaign attribution.', 'gateweir-consent-banner' ),
		'enable_gcm'                => 1,
		'enable_buffer_blocking'    => 1,
		'enable_analytics_category' => 1,
		'enable_marketing_category' => 1,
		'policy_version'            => 1,
	);
}

/**
 * Returns merged plugin settings.
 *
 * @return array<string, mixed>
 */
function cvwp_get_settings() {
	$defaults = cvwp_get_default_settings();
	$saved    = get_option( CVWP_OPTION_KEY, array() );

	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	return wp_parse_args( $saved, $defaults );
}

/**
 * Determines whether the consent banner should render for the current request.
 *
 * @param array<string, mixed>|null $settings Optional settings array.
 * @return bool
 */
function cvwp_should_render_banner( $settings = null ) {
	if ( null === $settings ) {
		$settings = cvwp_get_settings();
	}

	return (bool) apply_filters( 'cvwp_should_render_banner', true, $settings );
}

require_once CVWP_PLUGIN_DIR . 'includes/class-cvwp-blocker.php';
require_once CVWP_PLUGIN_DIR . 'includes/class-cvwp-gcm.php';
require_once CVWP_PLUGIN_DIR . 'includes/class-cvwp-admin.php';

/**
 * Enqueues frontend banner CSS and vanilla JS assets.
 *
 * @return void
 */
function cvwp_enqueue_frontend_assets() {
	if ( is_admin() ) {
		return;
	}

	$settings = cvwp_get_settings();
	if ( ! cvwp_should_render_banner( $settings ) ) {
		return;
	}

	wp_enqueue_style(
		'cvwp-banner',
		CVWP_PLUGIN_URL . 'assets/css/cvwp-banner.css',
		array(),
		CVWP_VERSION
	);

	wp_enqueue_script(
		'cvwp-banner',
		CVWP_PLUGIN_URL . 'assets/js/cvwp-banner.js',
		array(),
		CVWP_VERSION,
		true
	);

	$strings = array(
		'title'          => (string) $settings['banner_title'],
		'description'    => (string) $settings['banner_description'],
		'reject'         => (string) $settings['btn_reject'],
		'customize'      => (string) $settings['btn_customize'],
		'accept'         => (string) $settings['btn_accept'],
		'save'           => (string) $settings['btn_save'],
		'revisit'        => (string) $settings['btn_revisit'],
		'necessaryLabel' => (string) $settings['cat_necessary_label'],
		'necessaryDesc'  => (string) $settings['cat_necessary_desc'],
		'analyticsLabel' => (string) $settings['cat_analytics_label'],
		'analyticsDesc'  => (string) $settings['cat_analytics_desc'],
		'marketingLabel' => (string) $settings['cat_marketing_label'],
		'marketingDesc'  => (string) $settings['cat_marketing_desc'],
		'alwaysActive'   => __( 'Always Active', 'gateweir-consent-banner' ),
	);

	$strings = apply_filters( 'cvwp_banner_strings', $strings, $settings );

	$config = array(
		'version'         => max( 1, absint( $settings['policy_version'] ) ),
		'gcmEnabled'      => ! empty( $settings['enable_gcm'] ),
		'categories'      => array(
			'necessary' => true,
			'analytics' => ! empty( $settings['enable_analytics_category'] ),
			'marketing' => ! empty( $settings['enable_marketing_category'] ),
		),
		'strings'         => $strings,
		'consentLogUrl'   => '',
		'consentLogNonce' => '',
	);

	$config = apply_filters( 'cvwp_frontend_config', $config, $settings );

	wp_add_inline_script(
		'cvwp-banner',
		'window.cvwpConfig = ' . wp_json_encode( $config ) . ';',
		'before'
	);

	do_action( 'cvwp_enqueue_assets', $settings );
}

/**
 * Adds a Settings link on the WordPress Plugins screen.
 *
 * @param array<int, string> $links Existing action links.
 * @return array<int, string>
 */
function cvwp_plugin_action_links( $links ) {
	$url           = admin_url( 'options-general.php?page=cvwp-settings' );
	$settings_link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'gateweir-consent-banner' ) . '</a>';
	array_unshift( $links, $settings_link );

	return $links;
}

/**
 * Bootstraps GateWeir Consent Banner components.
 *
 * @return void
 */
function cvwp_bootstrap() {
	$blocker = new CVWP_Blocker();
	$blocker->init();

	$gcm = new CVWP_GCM();
	$gcm->init();

	if ( is_admin() ) {
		$admin = new CVWP_Admin();
		$admin->init();
	}

	add_action( 'wp_enqueue_scripts', 'cvwp_enqueue_frontend_assets', 20 );
	add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'cvwp_plugin_action_links' );
}
add_action( 'plugins_loaded', 'cvwp_bootstrap' );

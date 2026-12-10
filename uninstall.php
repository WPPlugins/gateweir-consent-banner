<?php
/**
 * Uninstall handler for GateWeir Consent Banner.
 *
 * Removes all GateWeir Consent Banner options and transients when uninstalled.
 *
 * @package GateWeir_Consent_Banner
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'cvwp_settings' );
delete_site_option( 'cvwp_settings' );

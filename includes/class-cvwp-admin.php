<?php
/**
 * WordPress Admin settings page for GateWeir Consent Banner.
 *
 * @package GateWeir_Consent_Banner
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CVWP_Admin
 */
class CVWP_Admin {

	/**
	 * Registers admin menu and settings hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'handle_save_settings' ) );
	}

	/**
	 * Adds Settings -> GateWeir Consent page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_options_page(
			__( 'GateWeir Consent', 'gateweir-consent-banner' ),
			__( 'GateWeir Consent', 'gateweir-consent-banner' ),
			'manage_options',
			'cvwp-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Registers the option via the WordPress Settings API.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'cvwp_settings_group',
			CVWP_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => cvwp_get_default_settings(),
			)
		);
	}

	/**
	 * Handles authenticated settings form submissions with nonce verification.
	 *
	 * @return void
	 */
	public function handle_save_settings() {
		if ( ! isset( $_POST['cvwp_nonce'] ) ) {
			return;
		}

		check_admin_referer( 'cvwp_save_settings', 'cvwp_nonce' );

		$action = isset( $_POST['cvwp_action'] ) ? sanitize_key( wp_unslash( $_POST['cvwp_action'] ) ) : '';
		if ( 'save_settings' !== $action ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to modify GateWeir Consent Banner settings.', 'gateweir-consent-banner' ), 403 );
		}

		$raw_input = isset( $_POST['cvwp_settings'] ) && is_array( $_POST['cvwp_settings'] )
			? array_map( 'sanitize_textarea_field', wp_unslash( $_POST['cvwp_settings'] ) )
			: array();

		$sanitized = $this->sanitize_settings( $raw_input );
		update_option( CVWP_OPTION_KEY, $sanitized );

		add_settings_error(
			'cvwp_messages',
			'cvwp_settings_saved',
			__( 'GateWeir Consent Banner settings saved.', 'gateweir-consent-banner' ),
			'updated'
		);
	}

	/**
	 * Sanitizes all settings fields before persistence.
	 *
	 * @param mixed $input Raw submitted settings array.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ) {
		$defaults = cvwp_get_default_settings();
		$input    = is_array( $input ) ? $input : array();

		$text_fields = array(
			'banner_title',
			'btn_reject',
			'btn_customize',
			'btn_accept',
			'btn_save',
			'btn_revisit',
			'cat_necessary_label',
			'cat_analytics_label',
			'cat_marketing_label',
		);

		$textarea_fields = array(
			'banner_description',
			'cat_necessary_desc',
			'cat_analytics_desc',
			'cat_marketing_desc',
		);

		$bool_fields = array(
			'enable_gcm',
			'enable_buffer_blocking',
			'enable_analytics_category',
			'enable_marketing_category',
		);

		$clean = array();

		foreach ( $text_fields as $key ) {
			$val           = isset( $input[ $key ] ) ? sanitize_text_field( (string) $input[ $key ] ) : '';
			$clean[ $key ] = '' !== $val ? $val : $defaults[ $key ];
		}

		foreach ( $textarea_fields as $key ) {
			$val           = isset( $input[ $key ] ) ? sanitize_textarea_field( (string) $input[ $key ] ) : '';
			$clean[ $key ] = '' !== $val ? $val : $defaults[ $key ];
		}

		foreach ( $bool_fields as $key ) {
			$clean[ $key ] = ! empty( $input[ $key ] ) ? 1 : 0;
		}

		$policy_version          = isset( $input['policy_version'] ) ? absint( $input['policy_version'] ) : 1;
		$clean['policy_version'] = max( 1, $policy_version );

		return $clean;
	}

	/**
	 * Renders the Settings -> GateWeir Consent administration screen.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'gateweir-consent-banner' ), 403 );
		}

		$tabs = array(
			'general' => __( 'General', 'gateweir-consent-banner' ),
		);
		$tabs = apply_filters( 'cvwp_admin_tabs', $tabs );

		if ( ! is_array( $tabs ) || empty( $tabs ) ) {
			$tabs = array( 'general' => __( 'General', 'gateweir-consent-banner' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin tab selection.
		$requested_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		$active_tab    = array_key_exists( $requested_tab, $tabs ) ? $requested_tab : 'general';
		$settings      = cvwp_get_settings();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'GateWeir Consent Banner Settings', 'gateweir-consent-banner' ); ?></h1>

			<?php settings_errors( 'cvwp_messages' ); ?>

			<?php if ( count( $tabs ) > 1 ) : ?>
				<nav class="nav-tab-wrapper" aria-label="<?php echo esc_attr__( 'GateWeir Consent Banner Sections', 'gateweir-consent-banner' ); ?>">
					<?php foreach ( $tabs as $tab_slug => $tab_label ) : ?>
						<?php
						$tab_url   = add_query_arg(
							array(
								'page' => 'cvwp-settings',
								'tab'  => sanitize_key( $tab_slug ),
							),
							admin_url( 'options-general.php' )
						);
						$tab_class = ( $active_tab === $tab_slug ) ? 'nav-tab nav-tab-active' : 'nav-tab';
						?>
						<a href="<?php echo esc_url( $tab_url ); ?>" class="<?php echo esc_attr( $tab_class ); ?>">
							<?php echo esc_html( $tab_label ); ?>
						</a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>

			<?php if ( 'general' === $active_tab ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'options-general.php?page=cvwp-settings&tab=general' ) ); ?>">
					<?php wp_nonce_field( 'cvwp_save_settings', 'cvwp_nonce' ); ?>
					<input type="hidden" name="cvwp_action" value="save_settings" />

					<h2><?php echo esc_html__( 'Banner Copy & Buttons', 'gateweir-consent-banner' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">
								<label for="cvwp_banner_title"><?php echo esc_html__( 'Banner Title', 'gateweir-consent-banner' ); ?></label>
							</th>
							<td>
								<input type="text" id="cvwp_banner_title" name="cvwp_settings[banner_title]" class="regular-text" value="<?php echo esc_attr( $settings['banner_title'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="cvwp_banner_description"><?php echo esc_html__( 'Banner Description', 'gateweir-consent-banner' ); ?></label>
							</th>
							<td>
								<textarea id="cvwp_banner_description" name="cvwp_settings[banner_description]" rows="3" class="large-text"><?php echo esc_textarea( $settings['banner_description'] ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="cvwp_btn_reject"><?php echo esc_html__( 'Reject All Button', 'gateweir-consent-banner' ); ?></label>
							</th>
							<td>
								<input type="text" id="cvwp_btn_reject" name="cvwp_settings[btn_reject]" class="regular-text" value="<?php echo esc_attr( $settings['btn_reject'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="cvwp_btn_customize"><?php echo esc_html__( 'Customize Button', 'gateweir-consent-banner' ); ?></label>
							</th>
							<td>
								<input type="text" id="cvwp_btn_customize" name="cvwp_settings[btn_customize]" class="regular-text" value="<?php echo esc_attr( $settings['btn_customize'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="cvwp_btn_accept"><?php echo esc_html__( 'Accept All Button', 'gateweir-consent-banner' ); ?></label>
							</th>
							<td>
								<input type="text" id="cvwp_btn_accept" name="cvwp_settings[btn_accept]" class="regular-text" value="<?php echo esc_attr( $settings['btn_accept'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="cvwp_btn_save"><?php echo esc_html__( 'Save Preferences Button', 'gateweir-consent-banner' ); ?></label>
							</th>
							<td>
								<input type="text" id="cvwp_btn_save" name="cvwp_settings[btn_save]" class="regular-text" value="<?php echo esc_attr( $settings['btn_save'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="cvwp_btn_revisit"><?php echo esc_html__( 'Cookie Settings Revisit Label', 'gateweir-consent-banner' ); ?></label>
							</th>
							<td>
								<input type="text" id="cvwp_btn_revisit" name="cvwp_settings[btn_revisit]" class="regular-text" value="<?php echo esc_attr( $settings['btn_revisit'] ); ?>" />
							</td>
						</tr>
					</table>

					<h2><?php echo esc_html__( 'Blocking, Categories & Consent Mode', 'gateweir-consent-banner' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Google Consent Mode v2', 'gateweir-consent-banner' ); ?></th>
							<td>
								<label for="cvwp_enable_gcm">
									<input type="checkbox" id="cvwp_enable_gcm" name="cvwp_settings[enable_gcm]" value="1" <?php checked( 1, absint( $settings['enable_gcm'] ) ); ?> />
									<?php echo esc_html__( 'Emit default-denied Google Consent Mode v2 signals at wp_head priority 1.', 'gateweir-consent-banner' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Output-Buffer Script Blocking', 'gateweir-consent-banner' ); ?></th>
							<td>
								<label for="cvwp_enable_buffer_blocking">
									<input type="checkbox" id="cvwp_enable_buffer_blocking" name="cvwp_settings[enable_buffer_blocking]" value="1" <?php checked( 1, absint( $settings['enable_buffer_blocking'] ) ); ?> />
									<?php echo esc_html__( 'Rewrite theme-hardcoded tracking scripts in frontend HTML before consent.', 'gateweir-consent-banner' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Consent Categories', 'gateweir-consent-banner' ); ?></th>
							<td>
								<fieldset>
									<label for="cvwp_enable_analytics_category">
										<input type="checkbox" id="cvwp_enable_analytics_category" name="cvwp_settings[enable_analytics_category]" value="1" <?php checked( 1, absint( $settings['enable_analytics_category'] ) ); ?> />
										<?php echo esc_html__( 'Show Analytics category (GA4, Hotjar)', 'gateweir-consent-banner' ); ?>
									</label>
									<br />
									<label for="cvwp_enable_marketing_category">
										<input type="checkbox" id="cvwp_enable_marketing_category" name="cvwp_settings[enable_marketing_category]" value="1" <?php checked( 1, absint( $settings['enable_marketing_category'] ) ); ?> />
										<?php echo esc_html__( 'Show Marketing category (GTM, Meta Pixel, TikTok Pixel)', 'gateweir-consent-banner' ); ?>
									</label>
								</fieldset>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="cvwp_policy_version"><?php echo esc_html__( 'Consent Policy Version', 'gateweir-consent-banner' ); ?></label>
							</th>
							<td>
								<input type="number" id="cvwp_policy_version" name="cvwp_settings[policy_version]" min="1" step="1" class="small-text" value="<?php echo esc_attr( (string) absint( $settings['policy_version'] ) ); ?>" />
								<p class="description"><?php echo esc_html__( 'Increment to request fresh consent after changing your cookie policy.', 'gateweir-consent-banner' ); ?></p>
							</td>
						</tr>
					</table>

					<?php submit_button( __( 'Save Settings', 'gateweir-consent-banner' ) ); ?>
				</form>
			<?php else : ?>
				<?php do_action( 'cvwp_admin_tab_content', $active_tab ); ?>
			<?php endif; ?>
		</div>
		<?php
	}
}

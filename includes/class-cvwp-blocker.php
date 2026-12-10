<?php
/**
 * Pre-consent script blocker for GateWeir Consent Banner.
 *
 * Rewrites matched enqueued and template-rendered tracking scripts into
 * inert text/plain tags until the visitor grants consent for that category.
 *
 * @package GateWeir_Consent_Banner
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CVWP_Blocker
 */
class CVWP_Blocker {

	/**
	 * Cached server-side consent state for the current request.
	 *
	 * @var array<string, bool>|null
	 */
	private $consent_cache = null;

	/**
	 * Registers WordPress hooks for script blocking.
	 *
	 * @return void
	 */
	public function init() {
		if ( is_admin() ) {
			return;
		}

		add_filter( 'script_loader_tag', array( $this, 'filter_script_loader_tag' ), 999, 3 );
		add_filter( 'wp_script_attributes', array( $this, 'filter_wp_script_attributes' ), 999, 1 );
		add_filter( 'wp_template_enhancement_output_buffer', array( $this, 'filter_template_enhancement_buffer' ), 20 );
		add_filter( 'template_include', array( $this, 'filter_template_include' ), 9999 );
	}

	/**
	 * Returns categorized script URL and inline substring patterns.
	 *
	 * @return array<string, array<int, string>>
	 */
	public function get_patterns() {
		$patterns = array(
			'analytics' => array(
				'googletagmanager.com/gtag/js',
				'google-analytics.com',
				'static.hotjar.com',
			),
			'marketing' => array(
				'googletagmanager.com/gtm.js',
				'connect.facebook.net',
				'fbevents.js',
				'analytics.tiktok.com',
			),
		);

		$filtered = apply_filters( 'cvwp_script_patterns', $patterns );

		return is_array( $filtered ) ? $filtered : $patterns;
	}

	/**
	 * Parses the first-party cvwp_consent cookie server-side if present.
	 *
	 * @return array<string, bool>
	 */
	public function get_server_consent() {
		if ( null !== $this->consent_cache ) {
			return $this->consent_cache;
		}

		$default = array(
			'necessary' => true,
			'analytics' => false,
			'marketing' => false,
		);

		if ( empty( $_COOKIE['cvwp_consent'] ) || ! is_string( $_COOKIE['cvwp_consent'] ) ) {
			$this->consent_cache = $default;
			return $this->consent_cache;
		}

		$raw     = sanitize_text_field( wp_unslash( $_COOKIE['cvwp_consent'] ) );
		$decoded = json_decode( rawurldecode( $raw ), true );

		if ( ! is_array( $decoded ) || ! isset( $decoded['v'] ) ) {
			$this->consent_cache = $default;
			return $this->consent_cache;
		}

		$this->consent_cache = array(
			'necessary' => true,
			'analytics' => ! empty( $decoded['analytics'] ),
			'marketing' => ! empty( $decoded['marketing'] ),
		);

		return $this->consent_cache;
	}

	/**
	 * Checks whether a consent category is already granted via cookie.
	 *
	 * @param string $category Consent category slug.
	 * @return bool
	 */
	public function is_category_consented( $category ) {
		if ( 'necessary' === $category ) {
			return true;
		}

		$consent = $this->get_server_consent();

		return ! empty( $consent[ $category ] );
	}

	/**
	 * Determines whether script blocking is active for the current request.
	 *
	 * @return bool
	 */
	public function should_block_request() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return false;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}

		if ( function_exists( 'is_feed' ) && is_feed() ) {
			return false;
		}

		if ( function_exists( 'is_robots' ) && is_robots() ) {
			return false;
		}

		if ( function_exists( 'is_trackback' ) && is_trackback() ) {
			return false;
		}

		return cvwp_should_render_banner();
	}

	/**
	 * Checks whether a script tag or handle belongs to GateWeir Consent Banner or is already non-executable.
	 *
	 * @param string $tag    HTML script tag.
	 * @param string $handle Optional WP script handle.
	 * @return bool
	 */
	public function is_exempt_script( $tag, $handle = '' ) {
		if ( 'cvwp-banner' === $handle || 0 === strpos( (string) $handle, 'cvwp-' ) ) {
			return true;
		}

		$markers = array(
			'cvwp-banner.js',
			'cvwp-gcm-default',
			'data-cvwp-exempt',
			'data-cvwp-category',
			'window.cvwpConfig',
		);

		foreach ( $markers as $marker ) {
			if ( false !== stripos( $tag, $marker ) ) {
				return true;
			}
		}

		if ( preg_match( '/<script\b[^>]*\btype\s*=\s*["\']?(?:text\/plain|application\/(?:ld\+)?json)["\']?/i', $tag ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Finds the first matching consent category for a script URL or tag content.
	 *
	 * @param string $haystack Script src, attributes, or inline body.
	 * @return string Empty string if no pattern matched.
	 */
	public function match_category( $haystack ) {
		if ( '' === $haystack ) {
			return '';
		}

		$patterns = $this->get_patterns();

		foreach ( $patterns as $category => $rules ) {
			if ( ! is_array( $rules ) ) {
				continue;
			}

			$clean_category = sanitize_key( (string) $category );
			if ( '' === $clean_category ) {
				continue;
			}

			foreach ( $rules as $pattern ) {
				if ( ! is_string( $pattern ) || '' === trim( $pattern ) ) {
					continue;
				}

				if ( false !== stripos( $haystack, $pattern ) ) {
					return $clean_category;
				}
			}
		}

		return '';
	}

	/**
	 * Filters enqueued script tags via script_loader_tag.
	 *
	 * @param string $tag    The complete script tag HTML.
	 * @param string $handle The script handle.
	 * @param string $src    The script source URL.
	 * @return string
	 */
	public function filter_script_loader_tag( $tag, $handle, $src ) {
		if ( ! $this->should_block_request() || $this->is_exempt_script( $tag, $handle ) ) {
			return $tag;
		}

		$category = $this->match_category( $src . ' ' . $tag );
		if ( '' === $category || $this->is_category_consented( $category ) ) {
			return $tag;
		}

		return $this->rewrite_script_tag( $tag, $category );
	}

	/**
	 * Filters script tag attributes via wp_script_attributes (WP 5.7+).
	 *
	 * @param array<string, mixed> $attributes Script element attributes.
	 * @return array<string, mixed>
	 */
	public function filter_wp_script_attributes( $attributes ) {
		if ( ! is_array( $attributes ) || ! $this->should_block_request() ) {
			return $attributes;
		}

		$id = isset( $attributes['id'] ) ? (string) $attributes['id'] : '';
		if ( '' !== $id && 0 === strpos( $id, 'cvwp-' ) ) {
			return $attributes;
		}

		if ( isset( $attributes['data-cvwp-exempt'] ) || isset( $attributes['data-cvwp-category'] ) ) {
			return $attributes;
		}

		if ( empty( $attributes['src'] ) || ! is_string( $attributes['src'] ) ) {
			return $attributes;
		}

		if ( false !== stripos( $attributes['src'], 'cvwp-banner.js' ) ) {
			return $attributes;
		}

		$category = $this->match_category( $attributes['src'] );
		if ( '' === $category || $this->is_category_consented( $category ) ) {
			return $attributes;
		}

		$attributes['type']               = 'text/plain';
		$attributes['data-cvwp-category'] = esc_attr( $category );
		$attributes['data-cvwp-src']      = $attributes['src'];
		unset( $attributes['src'] );

		return $attributes;
	}

	/**
	 * Filters the WordPress 6.9+ template enhancement output buffer when enabled.
	 *
	 * @param string $html Rendered HTML document.
	 * @return string
	 */
	public function filter_template_enhancement_buffer( $html ) {
		if ( ! $this->should_buffer_current_request() ) {
			return $html;
		}

		return $this->filter_html_output( $html );
	}

	/**
	 * Determines whether frontend HTML buffer rewriting should run for the request.
	 *
	 * @return bool
	 */
	private function should_buffer_current_request() {
		$settings = cvwp_get_settings();
		if ( empty( $settings['enable_buffer_blocking'] ) ) {
			return false;
		}

		if ( ! $this->should_block_request() ) {
			return false;
		}

		if ( function_exists( 'is_embed' ) && is_embed() ) {
			return false;
		}

		return true;
	}

	/**
	 * Captures and rewrites template output within a self-closing buffer on WP < 6.9.
	 *
	 * @param string $template Resolved template file path.
	 * @return string
	 */
	public function filter_template_include( $template ) {
		if ( function_exists( 'wp_start_template_enhancement_output_buffer' )
			&& has_action( 'template_redirect', 'wp_start_template_enhancement_output_buffer' ) ) {
			return $template;
		}

		if ( ! is_string( $template ) || '' === $template || ! is_readable( $template ) ) {
			return $template;
		}

		if ( ! $this->should_buffer_current_request() ) {
			return $template;
		}

		$empty_template = CVWP_PLUGIN_DIR . 'includes/empty-template.php';
		if ( ! is_readable( $empty_template ) ) {
			return $template;
		}

		global $posts, $post, $wp_did_header, $wp_query, $wp_rewrite, $wpdb, $wp_version, $wp, $id, $comment, $user_ID;

		$html = '';
		ob_start();
		try {
			include $template;
		} finally {
			$buffered = ob_get_clean();
			if ( is_string( $buffered ) ) {
				$html = $buffered;
			}
		}

		if ( '' !== $html ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rewritten full HTML document output.
			echo $this->filter_html_output( $html );
		}

		return $empty_template;
	}

	/**
	 * Rewrites matching hardcoded script tags in buffered HTML output.
	 *
	 * @param string $html Rendered HTML document.
	 * @return string
	 */
	public function filter_html_output( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<script' ) ) {
			return $html;
		}

		$result = preg_replace_callback(
			'/<script\b([^>]*)>(.*?)<\/script>/is',
			array( $this, 'rewrite_buffer_callback' ),
			$html
		);

		return is_string( $result ) ? $result : $html;
	}

	/**
	 * Callback for output buffer script regex replacement.
	 *
	 * @param array<int, string> $matches Regex match groups.
	 * @return string
	 */
	public function rewrite_buffer_callback( $matches ) {
		$full_tag = $matches[0];
		$attrs    = $matches[1];
		$body     = $matches[2];

		if ( $this->is_exempt_script( $full_tag ) ) {
			return $full_tag;
		}

		$category = $this->match_category( $attrs . ' ' . $body );
		if ( '' === $category || $this->is_category_consented( $category ) ) {
			return $full_tag;
		}

		return $this->rewrite_script_tag( $full_tag, $category );
	}

	/**
	 * Converts an executable script tag into a blocked text/plain script tag.
	 *
	 * @param string $tag      Full HTML script tag.
	 * @param string $category Consent category slug.
	 * @return string
	 */
	public function rewrite_script_tag( $tag, $category ) {
		$safe_category = esc_attr( sanitize_key( $category ) );

		$updated = preg_replace_callback(
			'/<script\b([^>]*)>/i',
			static function ( $open_match ) use ( $safe_category ) {
				$attr_str = $open_match[1];

				// Move src attribute to data-cvwp-src so browser never fetches pre-consent.
				$attr_str = preg_replace(
					'/\bsrc\s*=\s*(["\'])(.*?)\1/i',
					'data-cvwp-src=$1$2$1',
					$attr_str,
					1
				);

				// Replace existing type attribute or prepend type="text/plain".
				if ( preg_match( '/\btype\s*=\s*(["\'])(.*?)\1/i', $attr_str ) ) {
					$attr_str = preg_replace(
						'/\btype\s*=\s*(["\'])(.*?)\1/i',
						'type="text/plain"',
						$attr_str,
						1
					);
				} else {
					$attr_str = ' type="text/plain"' . $attr_str;
				}

				if ( false === stripos( $attr_str, 'data-cvwp-category' ) ) {
					$attr_str .= ' data-cvwp-category="' . $safe_category . '"';
				}

				return '<script' . $attr_str . '>';
			},
			$tag,
			1
		);

		return is_string( $updated ) ? $updated : $tag;
	}
}

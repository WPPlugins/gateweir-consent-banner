=== GateWeir Consent Banner ===
Contributors: clearstack
Tags: gdpr, cookie banner, consent mode, script blocker, privacy
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero-bloat GDPR cookie banner, pre-consent script blocker, and Google Consent Mode v2 integration with under 8KB vanilla JavaScript.

== Description ==

GateWeir Consent Banner is a lightweight, privacy-first GDPR cookie consent banner and pre-consent script blocker for WordPress. It runs with zero jQuery, zero external fonts or CDNs, zero dark patterns, and zero third-party phone-home requests.

= Key Features =

* **Ultra-Light Vanilla JavaScript (<8 KB):** Zero jQuery dependency, zero external requests, and safe DOM creation without `innerHTML`.
* **True Pre-Consent Script Blocking:** Automatically intercepts enqueued scripts (`script_loader_tag` and `wp_script_attributes`) and optional template output scripts (`wp_template_enhancement_output_buffer` / `template_include`) for Google Analytics 4, Google Tag Manager, Meta Pixel, TikTok Pixel, and Hotjar before consent is granted.
* **Google Consent Mode v2 Built In:** Emits default-denied `ad_storage`, `analytics_storage`, `ad_user_data`, and `ad_personalization` signals at `wp_head` priority 1, then pushes live `consent: update` calls when visitors save or restore preferences.
* **Zero Dark Patterns & WCAG Accessibility:** Equal-prominence Reject All, Customize, and Accept All buttons, unchecked non-essential categories by default, `role="dialog"` with `aria-modal="true"`, keyboard `Tab` focus trapping, `Escape` dismissal, and a persistent Cookie Settings revisit trigger.
* **Clean WordPress Admin Settings:** Configure banner text, button labels, categories, Google Consent Mode v2, and output-buffer blocking under Settings -> GateWeir Consent Banner.
* **Developer Hooks:** Extensible via `cvwp_script_patterns`, `cvwp_banner_strings`, `cvwp_should_render_banner`, `cvwp_frontend_config`, `cvwp_enqueue_assets`, `cvwp_admin_tabs`, and `cvwp_admin_tab_content`.

== Installation ==

1. Upload the `wp-gdpr-blocker-lite` folder to the `/wp-content/plugins/` directory, or install the plugin directly through the WordPress Plugins screen.
2. Activate **GateWeir Consent Banner** through the **Plugins** menu in WordPress.
3. Visit **Settings -> GateWeir Consent Banner** to customize banner copy, button labels, Google Consent Mode v2, and script blocking behavior.

== Frequently Asked Questions ==

= Does GateWeir Consent Banner require jQuery or external CDNs? =

No. The frontend consent banner is written in plain vanilla JavaScript (under 8 KB uncompressed) and standalone CSS with zero external dependencies.

= Which tracking scripts are blocked by default before consent? =

Out of the box, GateWeir Consent Banner blocks Google Analytics 4 (`googletagmanager.com/gtag/js`, `google-analytics.com`), Hotjar (`static.hotjar.com`), Google Tag Manager (`googletagmanager.com/gtm.js`), Meta Pixel (`connect.facebook.net`, `fbevents.js`), and TikTok Pixel (`analytics.tiktok.com`) until the visitor consents to the corresponding category.

= How does Google Consent Mode v2 work? =

When enabled, GateWeir Consent Banner prints a default-denied Google Consent Mode v2 initialization script at `wp_head` priority 1 before tracking tags load. When a visitor saves preferences or returns with a stored `cvwp_consent` cookie, GateWeir Consent Banner immediately dispatches `gtag('consent', 'update', ...)`.

= Does the plugin send data to external servers? =

No. GateWeir Consent Banner Lite operates 100% locally on your WordPress site and stores consent preferences in a first-party `cvwp_consent` cookie (`SameSite=Lax`).

== Changelog ==

= 1.0.0 =
* Initial release of GateWeir Consent Banner.
* Added pre-consent PHP script blocker (`script_loader_tag`, `wp_script_attributes`, and optional output-buffer rewrite).
* Added Google Consent Mode v2 default-denied head script and live `consent: update` bridge.
* Added accessible `<8KB` vanilla JS consent banner with equal-prominence controls and Cookie Settings revisit button.
* Added Settings -> GateWeir Consent Banner admin screen and clean `uninstall.php` cleanup.

== Upgrade Notice ==

= 1.0.0 =
Initial release of GateWeir Consent Banner.

== Privacy & Support ==

* Privacy Policy: https://clearstacktools.pages.dev/wp-gdpr-blocker/privacy.html
* Support & Security Contact: clearstacktools@gmail.com

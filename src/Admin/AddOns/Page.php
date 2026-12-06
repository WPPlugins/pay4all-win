<?php
namespace Pay4All\Win\Admin\AddOns;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Simple presentation page listing sibling Pay4All plugins. Each card
 * shows an « active » banner when the companion plugin is loaded, else
 * an « install from WordPress » button + a « learn more » link.
 */
final class Page {

	public static function register() : void {}

	public static function render() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'pay4all-win' ) );
		}
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$data = [
			'shop_active'   => is_plugin_active( 'pay4all-form/pay4all-form.php' )
				|| class_exists( '\\Pay4All\\Form\\Domain\\Customer' ),
			// Pay4All for TWINT ships under the historical `Twnt4All`
			// namespace (kept for BC with the free-plugin listing on
			// wp.org) and does NOT define a global version constant, so
			// checking the class name that the Bootstrap emits + the
			// canonical plugin path is the only reliable detection.
			'twint_active'  => is_plugin_active( 'pay4all-for-twint/pay4all-for-twint.php' )
				|| class_exists( '\\Twnt4All\\Bootstrap' ),
			'stripe_active' => defined( 'PAY4ALL_FOR_STRIPE_PLUGIN_VERSION' )
				|| class_exists( '\\Pay4AllForStripe\\Backend\\ConfigPage' ),
			'mypos_active'  => defined( 'PAY4ALL_FOR_MYPOS_PLUGIN_VERSION' )
				|| class_exists( '\\Pay4AllForMypos\\Bootstrap' ),
			'age_active'    => is_plugin_active( 'pay4all-age-verification/pay4all-age-verification.php' ),
			'lang'          => self::current_lang(),
		];
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- scoped variables read by the template.
		extract( $data, EXTR_SKIP );
		include P4ALL_WIN_PATH . 'templates/admin/addons.php';
	}

	public static function current_lang() : string {
		$lang = strtolower( substr( (string) determine_locale(), 0, 2 ) );
		return in_array( $lang, [ 'fr', 'de', 'it', 'en', 'es' ], true ) ? $lang : 'fr';
	}
}

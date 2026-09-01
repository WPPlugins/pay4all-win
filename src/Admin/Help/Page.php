<?php
namespace Pay4All\Win\Admin\Help;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * « Help » screen : documentation link + plain mailto: contact.
 *
 * The former « Contact support » form POSTed to a Pay4All-hosted endpoint
 * from the WP admin without an explicit per-action opt-in. WP.org
 * reviewers rightly considered that a phone-home pattern (guideline 7 /
 * external service disclosure). The form and its AJAX handler were
 * removed ; users now reach us via a standard mailto: link that opens
 * their local mail client -- no data ever leaves the browser through
 * this plugin.
 */
final class Page {

	/** Support inbox rendered in the Help page. */
	private const SUPPORT_EMAIL = 'support@pay4all.net';

	public static function register() : void {
		// No AJAX handlers : the Help page is pure static HTML now.
	}

	public static function render() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'pay4all-win' ) );
		}
		$support_email = self::SUPPORT_EMAIL;
		include P4ALL_WIN_PATH . 'templates/admin/help.php';
	}
}

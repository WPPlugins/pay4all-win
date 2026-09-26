<?php
/**
 * Plugin Name:       Pay4All WIN
 * Description:       Run multilingual online contests: build entry forms with drag-and-drop, print QR-codes, draw random winners and broadcast results by e-mail. Standalone, no WooCommerce required. Optional customer sync when Pay4All Shop is installed.
 * Version:           1.2.1
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Tested up to:      7.1
 * Author:            Pay4All
 * Author URI:        https://pay4all.net/
 * Text Domain:       pay4all-win
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'P4ALL_WIN_VERSION' ) ) {
	return;
}

define( 'P4ALL_WIN_VERSION',  '1.2.1' );
define( 'P4ALL_WIN_FILE',     __FILE__ );
define( 'P4ALL_WIN_PATH',     plugin_dir_path( __FILE__ ) );
define( 'P4ALL_WIN_URL',      plugin_dir_url( __FILE__ ) );
define( 'P4ALL_WIN_BASENAME', plugin_basename( __FILE__ ) );

spl_autoload_register( static function ( $class ) {
	$prefix = 'Pay4All\\Win\\';
	if ( strncmp( $class, $prefix, strlen( $prefix ) ) !== 0 ) {
		return;
	}
	$relative = substr( $class, strlen( $prefix ) );
	$file     = P4ALL_WIN_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
	if ( is_file( $file ) ) {
		require $file;
	}
} );

register_activation_hook( __FILE__, [ 'Pay4All\\Win\\Activator', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'Pay4All\\Win\\Deactivator', 'deactivate' ] );

add_action( 'plugins_loaded', static function () {
	\Pay4All\Win\Plugin::instance()->boot();
} );

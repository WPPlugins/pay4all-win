<?php
namespace Pay4All\Win\Admin;

use Pay4All\Win\PostTypes;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Top-level « Pay4All WIN » menu + submenus.
 *
 * Menu positions across the Pay4All plugin family :
 *   Pay4All SHOP   -> 80.1
 *   Pay4All WIN    -> 80.2   (this menu)
 *   Pay4All AGE    -> 80.3
 *   Pay4All STRIPE -> 80.7
 *   Pay4All TWINT  -> 81.5
 */
final class Menu {

	public const SLUG_TOP       = 'pay4all-win-dashboard';
	public const SLUG_DASHBOARD = 'pay4all-win-dashboard';
	public const SLUG_SETTINGS  = 'pay4all-win-settings';
	public const SLUG_HELP      = 'pay4all-win-help';
	public const SLUG_ADDONS    = 'pay4all-win-addons';
	public const SLUG_ENTRIES   = 'pay4all-win-entries';

	public static function register() : void {
		add_action( 'admin_menu', [ self::class, 'register_menu' ] );
		add_action( 'admin_menu', [ self::class, 'reorder_submenu' ], 9999 );
		add_filter( 'parent_file',  [ self::class, 'highlight_parent' ] );
		add_filter( 'plugin_action_links_' . P4ALL_WIN_BASENAME, [ self::class, 'add_settings_action_link' ] );
	}

	public static function add_settings_action_link( array $links ) : array {
		$url  = admin_url( 'admin.php?page=' . self::SLUG_SETTINGS );
		$link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'pay4all-win' ) . '</a>';
		array_unshift( $links, $link );
		return $links;
	}

	public static function register_menu() : void {
		$cap = 'manage_options';

		add_menu_page(
			__( 'Pay4All WIN', 'pay4all-win' ),
			__( 'Pay4All WIN', 'pay4all-win' ),
			$cap,
			self::SLUG_TOP,
			[ Dashboard\Page::class, 'render' ],
			'dashicons-awards',
			80.2
		);

		add_submenu_page(
			self::SLUG_TOP,
			__( 'Dashboard', 'pay4all-win' ),
			__( 'Dashboard', 'pay4all-win' ),
			$cap,
			self::SLUG_DASHBOARD,
			[ Dashboard\Page::class, 'render' ]
		);

		add_submenu_page(
			self::SLUG_TOP,
			__( 'Contests', 'pay4all-win' ),
			__( 'Contests', 'pay4all-win' ),
			$cap,
			'edit.php?post_type=' . PostTypes::CONTEST
		);

		add_submenu_page(
			self::SLUG_TOP,
			__( 'Settings', 'pay4all-win' ),
			__( 'Settings', 'pay4all-win' ),
			$cap,
			self::SLUG_SETTINGS,
			[ Settings\Page::class, 'render' ]
		);

		add_submenu_page(
			self::SLUG_TOP,
			__( 'Help', 'pay4all-win' ),
			__( 'Help', 'pay4all-win' ),
			$cap,
			self::SLUG_HELP,
			[ Help\Page::class, 'render' ]
		);

		add_submenu_page(
			self::SLUG_TOP,
			__( 'Add-ons', 'pay4all-win' ),
			__( 'Add-ons', 'pay4all-win' ),
			$cap,
			self::SLUG_ADDONS,
			[ AddOns\Page::class, 'render' ]
		);
	}

	/**
	 * Forces the submenu order : Dashboard -> Contests -> Settings.
	 * WP would otherwise inject the auto-registered CPT list wherever the
	 * post type happened to register, which is timing-dependent.
	 */
	public static function reorder_submenu() : void {
		global $submenu;
		if ( empty( $submenu[ self::SLUG_TOP ] ) || ! is_array( $submenu[ self::SLUG_TOP ] ) ) {
			return;
		}

		$desired = [
			self::SLUG_DASHBOARD,
			'edit.php?post_type=' . PostTypes::CONTEST,
			self::SLUG_SETTINGS,
			self::SLUG_HELP,
			self::SLUG_ADDONS,
		];

		$by_slug = [];
		foreach ( $submenu[ self::SLUG_TOP ] as $item ) {
			if ( isset( $item[2] ) ) { $by_slug[ (string) $item[2] ] = $item; }
		}

		$ordered = [];
		foreach ( $desired as $slug ) {
			if ( isset( $by_slug[ $slug ] ) ) {
				$ordered[] = $by_slug[ $slug ];
				unset( $by_slug[ $slug ] );
			}
		}
		foreach ( $by_slug as $item ) { $ordered[] = $item; }
		$submenu[ self::SLUG_TOP ] = array_values( $ordered );
	}

	public static function highlight_parent( $parent_file ) {
		global $current_screen;
		if ( $current_screen instanceof \WP_Screen
			&& $current_screen->post_type === PostTypes::CONTEST ) {
			return self::SLUG_TOP;
		}
		return $parent_file;
	}
}

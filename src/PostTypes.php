<?php
namespace Pay4All\Win;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Registers the p4all_contest CPT.
 *
 * The CPT is not public (no permalink / no theme page) : contests are shown
 * via [pay4all_contest id="..."] shortcode or via the standalone endpoint
 * ?p4all_win=<slug>. The admin UI is anchored under the top-level
 * « Pay4All WIN » menu (see Admin\Menu).
 */
final class PostTypes {

	public const CONTEST = 'p4all_contest';

	public static function register() : void {
		add_action( 'init', [ self::class, 'do_register' ], 5 );
	}

	public static function do_register() : void {
		register_post_type( self::CONTEST, [
			'labels'          => [
				'name'          => __( 'Contests', 'pay4all-win' ),
				'singular_name' => __( 'Contest', 'pay4all-win' ),
				'add_new_item'  => __( 'Add a contest', 'pay4all-win' ),
				'edit_item'     => __( 'Edit contest', 'pay4all-win' ),
				'new_item'      => __( 'New contest', 'pay4all-win' ),
				'search_items'  => __( 'Search a contest', 'pay4all-win' ),
				'not_found'     => __( 'No contests yet.', 'pay4all-win' ),
			],
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => false,
			'show_in_rest'    => false,
			'supports'        => [ 'title' ],
			'capability_type' => 'page',
			'map_meta_cap'    => true,
			'menu_icon'       => 'dashicons-awards',
		] );
	}
}

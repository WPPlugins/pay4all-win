<?php
namespace Pay4All\Win\Admin;

use Pay4All\Win\Domain\Contest;
use Pay4All\Win\PostTypes;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Appends post-state labels to the CPT list titles :
 * « Scheduled », « Active », « Ended » right next to the contest name.
 */
final class PostStates {

	public static function register() : void {
		add_filter( 'display_post_states', [ self::class, 'add_states' ], 10, 2 );
	}

	/**
	 * @param array<string,string> $states
	 */
	public static function add_states( array $states, \WP_Post $post ) : array {
		if ( $post->post_type !== PostTypes::CONTEST ) { return $states; }
		$status = Contest::status( (int) $post->ID );
		if ( $status === 'scheduled' ) { $states['p4all_win_scheduled'] = esc_html__( 'Scheduled', 'pay4all-win' ); }
		if ( $status === 'active' )    { $states['p4all_win_active']    = esc_html__( 'Active', 'pay4all-win' ); }
		if ( $status === 'ended' )     { $states['p4all_win_ended']     = esc_html__( 'Ended', 'pay4all-win' ); }
		return $states;
	}
}

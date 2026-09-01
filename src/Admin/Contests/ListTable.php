<?php
namespace Pay4All\Win\Admin\Contests;

use Pay4All\Win\Domain\Contest;
use Pay4All\Win\Domain\Entry;
use Pay4All\Win\PostTypes;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Custom columns for the p4all_contest CPT list screen.
 * Adds : Status (badge) - Dates - Winners - Entries - Shortcode.
 */
final class ListTable {

	public static function register() : void {
		add_filter( 'manage_' . PostTypes::CONTEST . '_posts_columns',        [ self::class, 'columns' ] );
		add_action( 'manage_' . PostTypes::CONTEST . '_posts_custom_column',  [ self::class, 'render_column' ], 10, 2 );
		add_action( 'admin_head-edit.php',                                    [ self::class, 'inject_list_css' ] );
	}

	public static function columns( array $columns ) : array {
		$new = [];
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( $key === 'title' ) {
				$new['p4all_win_status']    = esc_html__( 'Status', 'pay4all-win' );
				$new['p4all_win_dates']     = esc_html__( 'Period', 'pay4all-win' );
				$new['p4all_win_winners']   = esc_html__( 'Winners', 'pay4all-win' );
				$new['p4all_win_entries']   = esc_html__( 'Entries', 'pay4all-win' );
				$new['p4all_win_shortcode'] = esc_html__( 'Shortcode', 'pay4all-win' );
			}
		}
		return $new;
	}

	public static function render_column( string $column, int $post_id ) : void {
		switch ( $column ) {
			case 'p4all_win_status':
				echo wp_kses_post( self::status_badge( Contest::status( $post_id ) ) );
				break;

			case 'p4all_win_dates':
				$start = (string) get_post_meta( $post_id, Contest::META_START_AT, true );
				$end   = (string) get_post_meta( $post_id, Contest::META_END_AT, true );
				if ( $start === '' && $end === '' ) {
					echo '<span style="color:#888;">' . esc_html__( 'not set', 'pay4all-win' ) . '</span>';
				} else {
					echo esc_html( ( $start !== '' ? $start : '?' ) . ' - ' . ( $end !== '' ? $end : '?' ) );
				}
				break;

			case 'p4all_win_winners':
				echo (int) Contest::winners_count( $post_id );
				if ( Contest::drawn( $post_id ) ) {
					echo ' <span style="color:#00a32a;font-weight:600;">'
						. esc_html__( '(drawn)', 'pay4all-win' ) . '</span>';
				}
				break;

			case 'p4all_win_entries':
				echo (int) Entry::count_for_contest( $post_id );
				break;

			case 'p4all_win_shortcode':
				$sc = '[pay4all_contest id="' . (int) $post_id . '"]';
				echo '<code style="font-size:11px;">' . esc_html( $sc ) . '</code>';
				break;
		}
	}

	private static function status_badge( string $status ) : string {
		$map = [
			'draft'     => [ '#8c8f94', __( 'Draft', 'pay4all-win' ) ],
			'scheduled' => [ '#2271b1', __( 'Scheduled', 'pay4all-win' ) ],
			'active'    => [ '#00a32a', __( 'Active', 'pay4all-win' ) ],
			'ended'     => [ '#d63638', __( 'Ended', 'pay4all-win' ) ],
		];
		$entry = $map[ $status ] ?? $map['draft'];
		return sprintf(
			'<span style="display:inline-block;background:%s;color:#fff;font-size:11px;font-weight:600;padding:2px 8px;border-radius:10px;letter-spacing:.02em;text-transform:uppercase;">%s</span>',
			esc_attr( $entry[0] ),
			esc_html( $entry[1] )
		);
	}

	public static function inject_list_css() : void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen instanceof \WP_Screen ) { return; }
		if ( $screen->post_type !== PostTypes::CONTEST || $screen->base !== 'edit' ) { return; }
		wp_add_inline_style( 'pay4all-win-admin',
			'.wp-list-table .column-p4all_win_status{width:100px}'
			. '.wp-list-table .column-p4all_win_dates{width:200px}'
			. '.wp-list-table .column-p4all_win_winners{width:100px;text-align:center}'
			. '.wp-list-table .column-p4all_win_entries{width:90px;text-align:center}'
			. '.wp-list-table .column-p4all_win_shortcode{width:210px}'
		);
	}
}

<?php
namespace Pay4All\Win\Lib;

use Pay4All\Win\Domain\Contest;
use Pay4All\Win\PostTypes;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Thin wrapper around QrEncoder that :
 *
 *   1. Builds the entry URL for a given contest + language.
 *   2. Renders it as an inline SVG.
 *   3. Exposes a wp-admin AJAX endpoint used by the merchant admin JS
 *      to swap the preview live when the language selector changes.
 *
 * Everything happens in-process, no external service, no phone-home.
 */
final class QrRenderer {

	public const AJAX_ACTION = 'pay4all_win_qr_svg';
	public const NONCE       = 'pay4all_win_qr_svg';

	public static function register() : void {
		add_action( 'wp_ajax_' . self::AJAX_ACTION, [ self::class, 'handle_ajax' ] );
	}

	/**
	 * Builds the standalone entry URL used inside the QR payload.
	 */
	public static function entry_url( string $slug, string $lang = '' ) : string {
		$url = add_query_arg( 'p4all_win', $slug, home_url( '/' ) );
		if ( $lang !== '' ) {
			$url = add_query_arg( 'lang', sanitize_key( $lang ), $url );
		}
		return $url;
	}

	/**
	 * Renders the SVG for the given contest slug + language + pixel size.
	 * Returned string is ready to echo into an HTML document.
	 */
	public static function svg( string $slug, string $lang, int $size ) : string {
		$size = max( 100, min( 900, $size ) );
		$url  = self::entry_url( $slug, $lang );
		return QrEncoder::svg( $url, $size );
	}

	/**
	 * Emits `<a><svg>...</svg></a>` : a link wrapping the SVG that opens
	 * the entry page when clicked. Used both by the shortcode and the
	 * admin preview tool so they render identically.
	 */
	public static function link_wrapped( string $slug, string $lang, int $size, string $alt = '' ) : string {
		$svg = self::svg( $slug, $lang, $size );
		$url = self::entry_url( $slug, $lang );
		return '<a class="pay4all-win-qr__link" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $alt ) . '">' . $svg . '</a>';
	}

	/**
	 * AJAX endpoint : GET the SVG for a (slug, lang, size) triple. Used
	 * by the merchant admin JS to swap the preview + « Download » link
	 * without a page reload. Restricted to `edit_posts` capability so
	 * anonymous visitors can't rehydrate it.
	 *
	 * @return void  Streams JSON + exits.
	 */
	public static function handle_ajax() : void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'pay4all-win' ) ], 403 );
		}
		check_ajax_referer( self::NONCE, 'nonce' );

		$slug = isset( $_GET['slug'] ) ? sanitize_title( wp_unslash( (string) $_GET['slug'] ) ) : '';
		$lang = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( (string) $_GET['lang'] ) )  : '';
		$size = isset( $_GET['size'] ) ? absint( wp_unslash( (string) $_GET['size'] ) )        : 220;

		if ( $slug === '' ) {
			wp_send_json_error( [ 'message' => __( 'Invalid slug.', 'pay4all-win' ) ], 400 );
		}
		// Confirm the slug actually maps to a contest so we don't turn
		// this endpoint into a generic QR-of-anything oracle.
		$post = get_page_by_path( $slug, OBJECT, PostTypes::CONTEST );
		if ( ! ( $post instanceof \WP_Post ) || ! Contest::exists( (int) $post->ID ) ) {
			wp_send_json_error( [ 'message' => __( 'Contest not found.', 'pay4all-win' ) ], 404 );
		}

		wp_send_json_success( [
			'svg' => self::svg( $slug, $lang, $size ),
			'url' => self::entry_url( $slug, $lang ),
		] );
	}
}

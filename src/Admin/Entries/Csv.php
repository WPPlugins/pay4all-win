<?php
namespace Pay4All\Win\Admin\Entries;

use Pay4All\Win\Domain\Contest;
use Pay4All\Win\Domain\Entry;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * CSV export of a contest's entries.
 *
 * GET /wp-admin/admin-post.php?action=p4all_win_csv&contest=<id>&_wpnonce=...
 * Streams a text/csv download named `pay4all-win-<slug>-<date>.csv`.
 *
 * Uses `fputcsv()` on `php://output` with a UTF-8 BOM so Excel opens the
 * file without mangling accents. Semicolon separator (default in FR/DE
 * Excel) unless the merchant filters `pay4all_win_csv_separator`.
 */
final class Csv {

	public const ACTION = 'p4all_win_csv';

	public static function register() : void {
		add_action( 'admin_post_' . self::ACTION, [ self::class, 'handle' ] );
	}

	public static function handle() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'pay4all-win' ) );
		}

		$contest_id = isset( $_GET['contest'] ) ? (int) $_GET['contest'] : 0;
		check_admin_referer( 'pay4all_win_csv_' . $contest_id );

		if ( $contest_id <= 0 || ! Contest::exists( $contest_id ) ) {
			wp_die( esc_html__( 'Contest not found.', 'pay4all-win' ) );
		}

		$post    = get_post( $contest_id );
		$slug    = $post && $post->post_name !== '' ? $post->post_name : 'contest-' . $contest_id;
		$fname   = 'pay4all-win-' . sanitize_file_name( $slug ) . '-' . gmdate( 'Ymd-His' ) . '.csv';
		$sep     = (string) apply_filters( 'pay4all_win_csv_separator', ';' );
		$entries = Entry::list_for_contest( $contest_id, 100000, 0 );

		// Discover the union of custom-field keys so the CSV column layout
		// stays stable across rows even if a merchant deletes a field on
		// a later contest edit.
		$custom_keys = self::collect_custom_keys( $entries, $contest_id );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $fname . '"' );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streaming CSV to php://output is the canonical WP-Admin export pattern.
		$out = fopen( 'php://output', 'w' );
		if ( $out === false ) { exit; }

		// UTF-8 BOM so Excel autodetects charset without asking.
		echo "\xEF\xBB\xBF";

		$header = array_merge(
			[
				'id', 'created_at', 'winner_rank', 'lang',
				'firstname', 'lastname', 'email', 'phone',
				'address', 'npa', 'city', 'country',
				'question', 'marketing_consent',
			],
			array_map( static function ( $k ) { return 'cf_' . $k; }, $custom_keys )
		);
		fputcsv( $out, $header, $sep );

		foreach ( $entries as $row ) {
			$decoded = json_decode( (string) ( $row['custom_fields'] ?? '' ), true );
			$decoded = is_array( $decoded ) ? $decoded : [];

			$line = [
				(string) ( $row['id']                ?? '' ),
				(string) ( $row['created_at']        ?? '' ),
				(string) ( $row['winner_rank']       ?? '' ),
				(string) ( $row['lang']              ?? '' ),
				(string) ( $row['firstname']         ?? '' ),
				(string) ( $row['lastname']          ?? '' ),
				(string) ( $row['email']             ?? '' ),
				(string) ( $row['phone']             ?? '' ),
				(string) ( $row['address']           ?? '' ),
				(string) ( $row['npa']               ?? '' ),
				(string) ( $row['city']              ?? '' ),
				(string) ( $row['country']           ?? '' ),
				(string) ( $row['question']          ?? '' ),
				( ! empty( $row['marketing_consent'] ) ? '1' : '0' ),
			];
			foreach ( $custom_keys as $key ) {
				$line[] = isset( $decoded[ $key ] ) ? (string) $decoded[ $key ] : '';
			}
			fputcsv( $out, $line, $sep );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- pair for the fopen above.
		fclose( $out );
		exit;
	}

	/**
	 * @param array<int,array<string,mixed>> $entries
	 * @return string[]
	 */
	private static function collect_custom_keys( array $entries, int $contest_id ) : array {
		$keys = [];
		foreach ( Contest::custom_fields( $contest_id ) as $f ) {
			// HTML blocks are presentation only ; they carry no submitted
			// value and must not surface as an empty column in the CSV.
			if ( isset( $f['type'] ) && (string) $f['type'] === 'html' ) { continue; }
			if ( isset( $f['key'] ) ) { $keys[ (string) $f['key'] ] = true; }
		}
		foreach ( $entries as $row ) {
			$decoded = json_decode( (string) ( $row['custom_fields'] ?? '' ), true );
			if ( is_array( $decoded ) ) {
				foreach ( array_keys( $decoded ) as $k ) { $keys[ (string) $k ] = true; }
			}
		}
		return array_keys( $keys );
	}
}

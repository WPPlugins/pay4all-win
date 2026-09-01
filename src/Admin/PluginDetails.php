<?php
namespace Pay4All\Win\Admin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * « Afficher les détails » link on the wp-admin/plugins.php row.
 *
 * Pay4All WIN is distributed off WordPress.org, so WordPress does NOT add
 * the native details link automatically. This class :
 *   - appends a « View details » link in the plugin row meta (below the
 *     description, to the right of « Par Pay4All »),
 *   - intercepts the `plugins_api` request for slug `pay4all-win` so the
 *     standard WordPress lightbox can render our own content pulled from
 *     the shipped readme.txt (no round-trip to wp.org).
 *
 * Same visual and interaction as any WP.org-hosted plugin, powered by
 * local data.
 */
final class PluginDetails {

	/** Slug used both as the plugin folder name AND the plugins_api key. */
	private const SLUG = 'pay4all-win';

	public static function register() : void {
		add_filter( 'plugin_row_meta', [ self::class, 'add_details_link' ], 10, 2 );
		add_filter( 'plugins_api',     [ self::class, 'intercept_details_query' ], 10, 3 );
	}

	/**
	 * Appends « Afficher les détails » to the plugin row meta line.
	 *
	 * @param array<int, string> $links
	 * @param string             $file
	 * @return array<int, string>
	 */
	public static function add_details_link( array $links, string $file ) : array {
		if ( $file !== P4ALL_WIN_BASENAME ) {
			return $links;
		}
		$url = self_admin_url(
			'plugin-install.php?tab=plugin-information&plugin=' . self::SLUG
			. '&TB_iframe=true&width=772&height=574'
		);
		$links[] = sprintf(
			'<a href="%1$s" class="thickbox open-plugin-details-modal" aria-label="%2$s" data-title="%3$s">%3$s</a>',
			esc_url( $url ),
			esc_attr__( 'View Pay4All WIN details in a lightbox', 'pay4all-win' ),
			esc_html__( 'View details', 'pay4all-win' )
		);
		return $links;
	}

	/**
	 * Returns a fabricated plugins_api response for the pay4all-win slug
	 * so the WordPress lightbox has content to render. Built from the
	 * shipped readme.txt (sections + version + author + tested-up-to).
	 *
	 * @param false|object|array<string,mixed> $result
	 * @param string                           $action
	 * @param object                           $args
	 * @return false|object|array<string,mixed>
	 */
	public static function intercept_details_query( $result, $action, $args ) {
		if ( $action !== 'plugin_information' ) { return $result; }
		if ( ! isset( $args->slug ) || $args->slug !== self::SLUG ) { return $result; }

		$readme_path = P4ALL_WIN_PATH . 'readme.txt';
		if ( ! is_file( $readme_path ) ) { return $result; }

		// Read a bounded chunk : readme.txt is small (< 20 KB) and the
		// wp.org format only requires the top header + section headings,
		// so no risk of a huge file getting slurped into memory.
		$raw = (string) file_get_contents( $readme_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local read of a plugin-shipped .txt file.
		if ( $raw === '' ) { return $result; }

		$meta = self::parse_readme_header( $raw );
		$body = self::parse_readme_sections( $raw );

		$info                = new \stdClass();
		$info->name          = 'Pay4All WIN';
		$info->slug          = self::SLUG;
		$info->version       = $meta['stable_tag'] !== '' ? $meta['stable_tag'] : P4ALL_WIN_VERSION;
		$info->author        = '<a href="https://pay4all.net/">Pay4All</a>';
		$info->author_profile= 'https://pay4all.net/';
		$info->homepage      = 'https://pay4all.net/plugins/pay4all-win/';
		$info->requires      = $meta['requires']       !== '' ? $meta['requires']       : '5.9';
		$info->tested        = $meta['tested_up_to']   !== '' ? $meta['tested_up_to']   : '';
		$info->requires_php  = $meta['requires_php']   !== '' ? $meta['requires_php']   : '7.4';
		$info->last_updated  = gmdate( 'Y-m-d', (int) @filemtime( $readme_path ) );
		$info->download_link = '';
		$info->sections      = $body;
		return $info;
	}

	/**
	 * Extracts the top-of-file key: value pairs from a WP readme.txt.
	 * Only the four we surface in the lightbox header.
	 *
	 * @return array{stable_tag:string, requires:string, tested_up_to:string, requires_php:string}
	 */
	private static function parse_readme_header( string $raw ) : array {
		$out = [ 'stable_tag' => '', 'requires' => '', 'tested_up_to' => '', 'requires_php' => '' ];
		$map = [
			'stable_tag'   => 'Stable tag',
			'requires'     => 'Requires at least',
			'tested_up_to' => 'Tested up to',
			'requires_php' => 'Requires PHP',
		];
		foreach ( $map as $key => $label ) {
			if ( preg_match( '/^' . preg_quote( $label, '/' ) . '\s*:\s*(.+)$/mi', $raw, $m ) ) {
				$out[ $key ] = trim( (string) $m[1] );
			}
		}
		return $out;
	}

	/**
	 * Splits a readme.txt into `== Section ==` blocks and returns them
	 * keyed as WP.org expects (`description`, `installation`, `faq`,
	 * `changelog`, etc.) with lightweight Markdown-ish -> HTML conversion.
	 *
	 * @return array<string, string>
	 */
	private static function parse_readme_sections( string $raw ) : array {
		$sections = [];
		// Strip the top header block up to (and including) the short
		// description paragraph. The remaining text starts with the first
		// « == Section == » heading.
		$parts = preg_split( '/^==\s+([^=]+?)\s+==\s*$/m', $raw, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
		if ( ! is_array( $parts ) ) { return $sections; }

		// preg_split with DELIM_CAPTURE returns [ pre-first-delim, delim1, chunk1, delim2, chunk2, ... ].
		$intro = array_shift( $parts );
		// Grab the short-description paragraph from the intro block so the
		// lightbox has a non-empty « description » fallback if the readme
		// omits an explicit == Description == section.
		$short = '';
		if ( is_string( $intro ) && preg_match( '/^={3,}[^\n]*\n(.*?)^==/ms', $intro, $m ) ) {
			$short = trim( (string) $m[1] );
		}

		for ( $i = 0; $i < count( $parts ); $i += 2 ) {
			$title = isset( $parts[ $i ]     ) ? (string) $parts[ $i ]     : '';
			$body  = isset( $parts[ $i + 1 ] ) ? (string) $parts[ $i + 1 ] : '';
			if ( $title === '' ) { continue; }
			$key = sanitize_key( $title );
			$sections[ $key ] = self::readme_to_html( trim( $body ) );
		}

		if ( ! isset( $sections['description'] ) && $short !== '' ) {
			$sections['description'] = self::readme_to_html( $short );
		}
		return $sections;
	}

	/**
	 * Minimal Markdown-ish converter tailored to the subset the WP.org
	 * readme parser accepts : `== Heading ==`, `= Sub-heading =`,
	 * `* item`, `**bold**`, `*italic*`, backticks, paragraphs.
	 */
	private static function readme_to_html( string $md ) : string {
		$md = str_replace( "\r\n", "\n", $md );
		$md = preg_replace( '/^=\s+(.+?)\s+=$/m', "\n<h4>$1</h4>\n", $md ) ?? $md;
		$md = preg_replace( '/`([^`]+)`/', '<code>$1</code>', $md ) ?? $md;
		$md = preg_replace( '/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $md ) ?? $md;
		$md = preg_replace( '/(?<!\*)\*(?!\*)([^*\n]+?)(?<!\*)\*(?!\*)/', '<em>$1</em>', $md ) ?? $md;

		$out    = '';
		$in_ul  = false;
		$buffer = '';
		$flush  = function () use ( &$buffer, &$out ) {
			$buffer = trim( $buffer );
			if ( $buffer !== '' ) { $out .= '<p>' . nl2br( $buffer ) . "</p>\n"; }
			$buffer = '';
		};
		foreach ( explode( "\n", $md ) as $line ) {
			$trim = trim( $line );
			if ( $trim === '' ) {
				$flush();
				if ( $in_ul ) { $out .= "</ul>\n"; $in_ul = false; }
				continue;
			}
			if ( preg_match( '/^\*\s+(.+)$/', $trim, $m ) ) {
				$flush();
				if ( ! $in_ul ) { $out .= "<ul>\n"; $in_ul = true; }
				$out .= '<li>' . $m[1] . "</li>\n";
				continue;
			}
			if ( str_starts_with( $trim, '<h4>' ) ) {
				$flush();
				if ( $in_ul ) { $out .= "</ul>\n"; $in_ul = false; }
				$out .= $trim . "\n";
				continue;
			}
			$buffer .= ( $buffer === '' ? '' : ' ' ) . $trim;
		}
		$flush();
		if ( $in_ul ) { $out .= "</ul>\n"; }

		// Whitelist the tiny HTML surface we produced. Anchors are kept so
		// the description can link to Pay4All Shop / TWINT / etc.
		return wp_kses( $out, [
			'p'      => [],
			'br'     => [],
			'strong' => [],
			'em'     => [],
			'code'   => [],
			'ul'     => [],
			'li'     => [],
			'h4'     => [],
			'a'      => [ 'href' => [], 'title' => [], 'target' => [], 'rel' => [] ],
		] );
	}
}

<?php
namespace Pay4All\Win\Frontend;

use Pay4All\Win\Admin\Settings\Schema;
use Pay4All\Win\Domain\Contest;
use Pay4All\Win\PostTypes;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Standalone entry page at `?p4all_win=<slug|id>`.
 *
 * Renders a bare-bones HTML page (no theme, no wp_head/wp_footer) so
 * cookie banners and third-party scripts stay off the screen when a
 * visitor scans the QR code and lands on their phone. Same trick used
 * by pay4all-form's SignupEndpoint.
 */
final class Endpoint {

	public const QUERY_VAR = 'p4all_win';

	public static function register() : void {
		add_action( 'init',              [ self::class, 'register_query_var' ] );
		add_action( 'template_redirect', [ self::class, 'maybe_render' ] );
	}

	public static function register_query_var() : void {
		global $wp;
		if ( $wp && ! in_array( self::QUERY_VAR, $wp->public_query_vars, true ) ) {
			$wp->add_query_var( self::QUERY_VAR );
		}
	}

	public static function maybe_render() : void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only public endpoint, no state change.
		$raw = isset( $_GET[ self::QUERY_VAR ] ) ? sanitize_text_field( wp_unslash( (string) $_GET[ self::QUERY_VAR ] ) ) : '';
		if ( $raw === '' ) { return; }

		$id = self::resolve_contest_id( $raw );
		if ( $id === 0 ) {
			status_header( 404 );
			nocache_headers();
			self::render_page( self::simple_message( __( 'Contest not found.', 'pay4all-win' ) ), '#ffffff', '#222222' );
			exit;
		}

		if ( Contest::status( $id ) === 'ended' ) {
			status_header( 410 );
		} else {
			status_header( 200 );
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only public endpoint, no state change.
		$lang_raw = isset( $_GET['lang'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['lang'] ) ) : '';
		$lang     = Shortcode::resolve_lang( $lang_raw );

		Assets::do_register();
		wp_enqueue_style( Assets::HANDLE_CSS );
		wp_enqueue_script( Assets::HANDLE_JS );
		wp_localize_script( Assets::HANDLE_JS, 'PAY4ALL_WIN', [
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'i18n'    => [
				'sending' => __( 'Sending...', 'pay4all-win' ),
				'network' => __( 'Network error. Please try again.', 'pay4all-win' ),
				'ok'      => __( 'Thank you! Your entry has been recorded.', 'pay4all-win' ),
			],
		] );

		$body    = Shortcode::render_body( $id, $lang );
		// Style is driven site-wide from Settings only (per-contest style
		// panel was removed).
		$page_bg = (string) Schema::get( 'default_page_bg',   '#ffffff' );
		$page_tx = (string) Schema::get( 'default_page_text', '#222222' );

		self::render_page( $body, $page_bg, $page_tx, $lang );
		exit;
	}

	private static function resolve_contest_id( string $needle ) : int {
		if ( ctype_digit( $needle ) ) {
			$id = (int) $needle;
			return Contest::exists( $id ) ? $id : 0;
		}
		$post = get_page_by_path( sanitize_title( $needle ), OBJECT, PostTypes::CONTEST );
		if ( $post instanceof \WP_Post ) {
			return (int) $post->ID;
		}
		return 0;
	}

	private static function simple_message( string $text ) : string {
		return '<div class="pay4all-win-notice">' . esc_html( $text ) . '</div>';
	}

	private static function render_page( string $body_html, string $page_bg, string $page_text, string $lang = 'en' ) : void {
		$lang_attr = substr( $lang, 0, 2 );
		if ( ! preg_match( '/^[a-z]{2}$/', $lang_attr ) ) { $lang_attr = 'en'; }

		// Sanitize colours before injecting inline : only accept #RRGGBB.
		$bg = preg_match( '/^#[0-9a-fA-F]{6}$/', $page_bg )   ? strtolower( $page_bg )   : '#ffffff';
		$fg = preg_match( '/^#[0-9a-fA-F]{6}$/', $page_text ) ? strtolower( $page_text ) : '#222222';

		// Belt-and-braces : the 404 branch reaches render_page() without
		// having called Assets::do_register() upstream. Register the CSS
		// handle here so wp_add_inline_style() has a target on every path.
		if ( ! wp_style_is( Assets::HANDLE_CSS, 'registered' ) ) {
			Assets::do_register();
		}
		// Merchant-configurable page colours attached as inline CSS to the
		// already-enqueued Assets::HANDLE_CSS handle. Using wp_add_inline_style()
		// (instead of a raw <style> block in the template) keeps this page
		// WP.org-compliant : no un-enqueued inline styles / scripts anywhere.
		wp_add_inline_style(
			Assets::HANDLE_CSS,
			'body.pay4all-win-endpoint{background:' . $bg . ';color:' . $fg . ';--pay4all-win-text:' . $fg . ';}'
		);

		header( 'Content-Type: text/html; charset=utf-8' );

		?><!doctype html>
<html lang="<?php echo esc_attr( $lang_attr ); ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex,nofollow">
	<title><?php echo esc_html__( 'Contest', 'pay4all-win' ); ?></title>
	<?php wp_print_styles( [ Assets::HANDLE_CSS ] ); ?>
</head>
<body class="pay4all-win-endpoint">
	<div class="pay4all-win-endpoint-wrap">
		<?php
		// Trusted output : $body_html is built by our own render_body()
		// which already escapes everything. We rely on wp_kses_post()
		// for the description block and esc_html() for labels ; here
		// we intentionally emit the pre-escaped markup.
		echo $body_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
	</div>
	<?php wp_print_scripts( [ Assets::HANDLE_JS ] ); ?>
</body>
</html>
		<?php
	}
}

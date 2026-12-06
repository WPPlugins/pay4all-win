<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** @var string $support_email */

$p4all_win_help_lang = strtolower( substr( determine_locale(), 0, 2 ) );
if ( ! in_array( $p4all_win_help_lang, [ 'fr', 'de', 'it', 'en', 'es' ], true ) ) {
	$p4all_win_help_lang = 'fr';
}
$p4all_win_docs_url = add_query_arg( 'lang', $p4all_win_help_lang, 'https://pay4all.net/p/pay4all-win' );

// Pre-fill a subject line so the merchant's mail client opens with a
// useful thread title. Any %-signs, spaces etc. are rawurlencoded.
$p4all_win_mail_subject = sprintf(
	/* translators: %s = site host (e.g. example.com). */
	__( 'Pay4All WIN question - %s', 'pay4all-win' ),
	(string) wp_parse_url( home_url(), PHP_URL_HOST )
);
$p4all_win_mailto = 'mailto:' . rawurlencode( $support_email )
	. '?subject=' . rawurlencode( $p4all_win_mail_subject );
?>
<div class="wrap p4all-win-help">
	<h1><?php esc_html_e( 'Help', 'pay4all-win' ); ?></h1>

	<div class="p4all-win-card">
		<h2 class="p4all-win-card__title"><?php esc_html_e( 'Documentation', 'pay4all-win' ); ?></h2>
		<p><?php esc_html_e( 'Guides and video tutorials are available on Pay4All.net.', 'pay4all-win' ); ?></p>
		<p>
			<a class="button button-primary"
			   href="<?php echo esc_url( $p4all_win_docs_url ); ?>"
			   target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Open documentation', 'pay4all-win' ); ?>
			</a>
		</p>
	</div>

	<div class="p4all-win-card">
		<h2 class="p4all-win-card__title"><?php esc_html_e( 'Contact Pay4All support', 'pay4all-win' ); ?></h2>
		<p>
			<?php
			printf(
				/* translators: %s = support e-mail address. */
				esc_html__( 'Questions and feature requests are welcome by e-mail at %s. Clicking the button below opens your local mail client - no data is sent through this plugin.', 'pay4all-win' ),
				'<strong>' . esc_html( $support_email ) . '</strong>'
			);
			?>
		</p>
		<p>
			<a class="button button-primary"
			   href="<?php echo esc_url( $p4all_win_mailto ); ?>">
				<?php esc_html_e( 'Write to support', 'pay4all-win' ); ?>
			</a>
		</p>
	</div>
</div>

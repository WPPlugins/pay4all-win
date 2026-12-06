<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

use Pay4All\Win\Lib\QrRenderer;

/** @var int      $id */
/** @var string   $shortcode */
/** @var string   $endpoint_url */
/** @var string   $slug */
/** @var string[] $qr_languages */

$p4all_win_lang_labels = [
	'fr' => __( 'French',  'pay4all-win' ),
	'de' => __( 'German',  'pay4all-win' ),
	'it' => __( 'Italian', 'pay4all-win' ),
	'en' => __( 'English', 'pay4all-win' ),
	'es' => __( 'Spanish', 'pay4all-win' ),
];

// Default preview : primary language. QR is generated server-side by our
// own encoder ; no external service is contacted.
$p4all_win_default_lang = $qr_languages[0] ?? 'fr';
$p4all_win_qr_url       = QrRenderer::entry_url( $slug, $p4all_win_default_lang );
$p4all_win_qr_svg       = QrRenderer::svg( $slug, $p4all_win_default_lang, 220 );
// Data URL for the "Download the QR code" link : the browser fetches
// the SVG straight from the anchor's href, no additional HTTP request.
$p4all_win_qr_data_url  = 'data:image/svg+xml;base64,' . base64_encode( $p4all_win_qr_svg );
?>
<p style="margin-top:0;">
	<label style="font-weight:600;"><?php esc_html_e( 'Inline form', 'pay4all-win' ); ?></label>
	<input type="text" readonly class="p4all-win-copy" style="width:100%;font-family:monospace;"
	       value="<?php echo esc_attr( $shortcode ); ?>">
</p>

<div class="p4all-win-qr-tool" data-slug="<?php echo esc_attr( $slug ); ?>"
     style="margin-top:14px;padding-top:12px;border-top:1px solid #eee;">
	<label for="pay4all-win-qr-lang" style="display:block;font-weight:600;margin-bottom:6px;">
		<?php esc_html_e( 'QR code', 'pay4all-win' ); ?>
	</label>

	<select id="pay4all-win-qr-lang" class="p4all-win-qr-tool__lang" style="min-width:160px;">
		<?php foreach ( $qr_languages as $p4all_win_lang ) : ?>
			<option value="<?php echo esc_attr( $p4all_win_lang ); ?>"
			        <?php selected( $p4all_win_lang, $p4all_win_default_lang ); ?>>
				<?php echo esc_html( $p4all_win_lang_labels[ $p4all_win_lang ] ?? strtoupper( $p4all_win_lang ) ); ?>
				(<?php echo esc_html( $p4all_win_lang ); ?>)
			</option>
		<?php endforeach; ?>
	</select>

	<div class="p4all-win-qr-tool__preview-wrap" style="margin-top:8px;width:220px;">
		<?php
		// Trusted inline SVG built by our own encoder above ; escaping
		// would break the vector. No user input reaches the SVG stream.
		echo $p4all_win_qr_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
	</div>

	<p style="margin:10px 0 0;display:flex;gap:8px;flex-wrap:wrap;">
		<a class="button button-primary p4all-win-qr-tool__download"
		   href="<?php echo esc_attr( $p4all_win_qr_data_url ); ?>"
		   download="<?php echo esc_attr( 'pay4all-win-' . $slug . '-' . $p4all_win_default_lang . '.svg' ); ?>">
			<?php esc_html_e( 'Download the QR code', 'pay4all-win' ); ?>
		</a>
		<a class="button p4all-win-qr-tool__preview"
		   href="<?php echo esc_url( $p4all_win_qr_url ); ?>"
		   target="_blank" rel="noopener">
			<?php esc_html_e( 'Preview', 'pay4all-win' ); ?>
		</a>
	</p>
</div>

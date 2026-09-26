<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

use Pay4All\Win\Admin\Entries\Page as EntriesPage;

/** @var int    $contest_id */
/** @var \WP_Post $contest */
/** @var array<int,array<string,mixed>> $entries */
/** @var int    $total */
/** @var int    $winners_count */
/** @var bool   $drawn */
/** @var string $status */
/** @var string $csv_url */
/** @var array<int,array<string,mixed>> $contest_fields */
/** @var string $admin_lang */
/** @var string $primary_lang */

$p4all_win_flag = isset( $_GET['draw'] ) ? sanitize_key( wp_unslash( (string) $_GET['draw'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flash.

// Map each configured field key to (label, resolver). « terms » has no stored
// value so we skip it. Optional-default keys map to typed DB columns ; custom
// merchant-added keys read from the JSON custom_fields blob.
$p4all_win_column_defs = [];
foreach ( $contest_fields as $p4all_win_field ) {
	$p4all_win_key = isset( $p4all_win_field['key'] ) ? (string) $p4all_win_field['key'] : '';
	if ( $p4all_win_key === '' || $p4all_win_key === 'terms' ) { continue; }
	// HTML blocks are presentation on the form, never stored on entries,
	// so they must not surface as a column in the participants listing.
	if ( isset( $p4all_win_field['type'] ) && (string) $p4all_win_field['type'] === 'html' ) { continue; }

	$p4all_win_labels = isset( $p4all_win_field['labels'] ) && is_array( $p4all_win_field['labels'] ) ? $p4all_win_field['labels'] : [];
	$p4all_win_label  = '';
	foreach ( [ $admin_lang, $primary_lang, 'fr', 'en' ] as $p4all_win_try_lang ) {
		if ( ! empty( $p4all_win_labels[ $p4all_win_try_lang ] ) ) {
			$p4all_win_label = (string) $p4all_win_labels[ $p4all_win_try_lang ];
			break;
		}
	}
	if ( $p4all_win_label === '' ) { $p4all_win_label = $p4all_win_key; }

	$p4all_win_column_defs[] = [
		'key'   => $p4all_win_key,
		'label' => $p4all_win_label,
	];
}

/**
 * Extracts the printable value for a given field key from an entry row.
 * Core / optional-default fields map to their typed column ; anything else
 * comes from the JSON custom_fields blob (decoded once per row upstream).
 */
$p4all_win_read_field = static function ( array $row, string $key, array $decoded_custom ) {
	switch ( $key ) {
		case 'firstname':       return (string) ( $row['firstname'] ?? '' );
		case 'lastname':        return (string) ( $row['lastname']  ?? '' );
		case 'email':           return (string) ( $row['email']     ?? '' );
		case 'phone':           return (string) ( $row['phone']     ?? '' );
		case 'address':         return (string) ( $row['address']   ?? '' );
		case 'pay4allshop_npa': return (string) ( $row['npa']       ?? '' );
		case 'city':            return (string) ( $row['city']      ?? '' );
		case 'country':         return (string) ( $row['country']   ?? '' );
		case 'question':        return (string) ( $row['question']  ?? '' );
		default:                return isset( $decoded_custom[ $key ] ) ? (string) $decoded_custom[ $key ] : '';
	}
};
?>
<div class="wrap">
	<h1>
		<?php
		/* translators: %s = contest title. */
		printf( esc_html__( 'Entries - %s', 'pay4all-win' ), esc_html( $contest->post_title ) );
		?>
	</h1>

	<p>
		<a class="button" href="<?php echo esc_url( get_edit_post_link( $contest_id ) ); ?>">
			← <?php esc_html_e( 'Back to the contest', 'pay4all-win' ); ?>
		</a>
		<a class="button" href="<?php echo esc_url( $csv_url ); ?>" style="margin-left:6px;">
			<?php esc_html_e( 'Export CSV', 'pay4all-win' ); ?>
		</a>
	</p>

	<?php if ( $p4all_win_flag === 'drawn' ) : ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Winners drawn.', 'pay4all-win' ); ?></p>
		</div>
	<?php elseif ( $p4all_win_flag === 'reset' ) : ?>
		<div class="notice notice-warning is-dismissible">
			<p><?php esc_html_e( 'Draw reset. You can run the draw again.', 'pay4all-win' ); ?></p>
		</div>
	<?php elseif ( $p4all_win_flag === 'empty' ) : ?>
		<div class="notice notice-error is-dismissible">
			<p><?php esc_html_e( 'No entries to draw from.', 'pay4all-win' ); ?></p>
		</div>
	<?php elseif ( $p4all_win_flag === 'not_enough' ) : ?>
		<div class="notice notice-error is-dismissible">
			<p><?php esc_html_e( 'Not enough entries for the number of winners requested.', 'pay4all-win' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( isset( $_GET['deleted'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flash. ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Entry deleted.', 'pay4all-win' ); ?></p>
		</div>
	<?php endif; ?>

	<div id="pay4all-win-draw" class="postbox" style="padding:16px 18px;margin-top:16px;max-width:820px;">
		<h2 style="margin-top:0;"><?php esc_html_e( 'Draw the winners', 'pay4all-win' ); ?></h2>

		<p>
			<?php
			printf(
				/* translators: 1: number of entries, 2: number of winners. */
				esc_html__( '%1$d entries collected. Number of winners set on the contest editor: %2$d.', 'pay4all-win' ),
				(int) $total,
				(int) $winners_count
			);
			?>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action"  value="pay4all_win_draw">
			<input type="hidden" name="contest" value="<?php echo (int) $contest_id; ?>">
			<?php wp_nonce_field( EntriesPage::NONCE_ACTION . '_' . $contest_id, EntriesPage::NONCE_FIELD ); ?>

			<?php if ( ! $drawn ) : ?>
				<input type="hidden" name="draw_action" value="draw">

				<?php
					$p4all_win_period_options = [
						'all'        => __( 'All entries (no date filter)', 'pay4all-win' ),
						'today'      => __( 'Today', 'pay4all-win' ),
						'yesterday'  => __( 'Yesterday', 'pay4all-win' ),
						'this_month' => __( 'This month', 'pay4all-win' ),
						'last_month' => __( 'Last month', 'pay4all-win' ),
						'custom'     => __( 'Custom date range', 'pay4all-win' ),
					];
				?>
				<p>
					<label for="p4all_win_period" style="font-weight:600;">
						<?php esc_html_e( 'Draw from participants who entered', 'pay4all-win' ); ?>
					</label>
					<br>
					<select id="p4all_win_period" name="period" style="min-width:260px;">
						<?php foreach ( $p4all_win_period_options as $p4all_win_period_val => $p4all_win_period_label ) : ?>
							<option value="<?php echo esc_attr( $p4all_win_period_val ); ?>">
								<?php echo esc_html( $p4all_win_period_label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</p>

				<p id="p4all_win_period_custom" style="display:none;margin-left:0;">
					<label for="p4all_win_period_from">
						<?php esc_html_e( 'From', 'pay4all-win' ); ?>
					</label>
					<input type="date" id="p4all_win_period_from" name="period_from" value="">
					&nbsp;
					<label for="p4all_win_period_to">
						<?php esc_html_e( 'To', 'pay4all-win' ); ?>
					</label>
					<input type="date" id="p4all_win_period_to" name="period_to" value="">
				</p>
				<script>
				(function () {
					var sel = document.getElementById('p4all_win_period');
					var box = document.getElementById('p4all_win_period_custom');
					if (!sel || !box) { return; }
					function refresh() { box.style.display = sel.value === 'custom' ? '' : 'none'; }
					sel.addEventListener('change', refresh);
					refresh();
				})();
				</script>

				<p>
					<label>
						<input type="checkbox" name="notify_winners" value="1" checked>
						<?php esc_html_e( 'Send a "You won" e-mail to the drawn winners.', 'pay4all-win' ); ?>
					</label>
				</p>
				<p>
					<label>
						<input type="checkbox" name="notify_all" value="1">
						<?php esc_html_e( 'Send a "Contest results" e-mail to every participant (winners + non-winners).', 'pay4all-win' ); ?>
					</label>
				</p>

				<?php
					// Confirmation strings passed as data-attributes so the
					// JS below can compose a message that reflects which
					// checkboxes are actually ticked at click time. The
					// « send to all » branch spells out the cron behaviour
					// so the merchant knows the batch may take hours.
					$p4all_win_confirm_intro = __( 'Draw the winners now?', 'pay4all-win' );
					$p4all_win_confirm_line_winners = __( '- A "You won" e-mail will be sent to each drawn winner.', 'pay4all-win' );
					/* translators: 1: total participant count enqueued for the broadcast. */
					$p4all_win_confirm_line_all = sprintf(
						/* translators: 1: total participant count enqueued for the broadcast. */
						__( '- A "Contest results" e-mail will be enqueued for every participant (%1$d recipient(s), sent in batches by the cron - may take hours to drain).', 'pay4all-win' ),
						(int) $total
					);
					$p4all_win_confirm_line_none = __( 'No e-mail will be sent (both notification options are unchecked).', 'pay4all-win' );
				?>
				<button type="submit" class="button button-primary"
				        data-p4all-win-draw-confirm="1"
				        data-msg-intro="<?php echo esc_attr( $p4all_win_confirm_intro ); ?>"
				        data-msg-winners="<?php echo esc_attr( $p4all_win_confirm_line_winners ); ?>"
				        data-msg-all="<?php echo esc_attr( $p4all_win_confirm_line_all ); ?>"
				        data-msg-none="<?php echo esc_attr( $p4all_win_confirm_line_none ); ?>">
					<?php esc_html_e( 'Draw now', 'pay4all-win' ); ?>
				</button>
				<script>
				(function () {
					var btn = document.currentScript.previousElementSibling;
					if (!btn) { return; }
					btn.addEventListener('click', function (e) {
						var form = btn.closest('form');
						if (!form) { return; }
						var w = form.querySelector('input[name="notify_winners"]');
						var a = form.querySelector('input[name="notify_all"]');
						var lines = [ btn.getAttribute('data-msg-intro') ];
						var any = false;
						if (w && w.checked) { lines.push('', btn.getAttribute('data-msg-winners')); any = true; }
						if (a && a.checked) { lines.push('', btn.getAttribute('data-msg-all'));     any = true; }
						if (!any)           { lines.push('', btn.getAttribute('data-msg-none')); }
						if (!confirm(lines.join('\n'))) { e.preventDefault(); }
					});
				})();
				</script>
			<?php else : ?>
				<input type="hidden" name="draw_action" value="reset">
				<p class="description">
					<?php esc_html_e( 'A draw has already been performed. Reset it to change the winners count or run a new draw.', 'pay4all-win' ); ?>
				</p>
				<button type="submit" class="button"
				        onclick="return confirm(<?php echo wp_json_encode( __( 'Reset the current winners? They will lose their status.', 'pay4all-win' ) ); ?>);">
					<?php esc_html_e( 'Reset the draw', 'pay4all-win' ); ?>
				</button>
			<?php endif; ?>
		</form>
	</div>

	<h2 style="margin-top:24px;"><?php esc_html_e( 'Entries', 'pay4all-win' ); ?></h2>

	<?php if ( empty( $entries ) ) : ?>
		<p><?php esc_html_e( 'No entries yet.', 'pay4all-win' ); ?></p>
	<?php else : ?>
		<div style="overflow-x:auto;">
		<table class="widefat striped">
			<thead>
				<tr>
					<th style="width:70px;"><?php esc_html_e( 'Rank', 'pay4all-win' ); ?></th>
					<?php foreach ( $p4all_win_column_defs as $p4all_win_col ) : ?>
						<th><?php echo esc_html( $p4all_win_col['label'] ); ?></th>
					<?php endforeach; ?>
					<th style="width:140px;"><?php esc_html_e( 'Submitted', 'pay4all-win' ); ?></th>
					<th style="width:90px;"><?php esc_html_e( 'Actions', 'pay4all-win' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $entries as $p4all_win_row ) :
					$p4all_win_rank = isset( $p4all_win_row['winner_rank'] ) && $p4all_win_row['winner_rank'] !== null
						? (int) $p4all_win_row['winner_rank'] : 0;
					$p4all_win_delete_nonce = wp_create_nonce( 'pay4all_win_delete_entry_' . (int) $p4all_win_row['id'] );
					$p4all_win_custom_decoded = json_decode( (string) ( $p4all_win_row['custom_fields'] ?? '' ), true );
					if ( ! is_array( $p4all_win_custom_decoded ) ) { $p4all_win_custom_decoded = []; }
				?>
					<tr>
						<td>
							<?php if ( $p4all_win_rank > 0 ) : ?>
								<span style="display:inline-block;background:#00a32a;color:#fff;padding:2px 8px;border-radius:10px;font-weight:600;font-size:11px;">
									#<?php echo (int) $p4all_win_rank; ?>
								</span>
							<?php else : ?>
								<span style="color:#888;">-</span>
							<?php endif; ?>
						</td>
						<?php foreach ( $p4all_win_column_defs as $p4all_win_col ) :
							$p4all_win_value = $p4all_win_read_field( $p4all_win_row, $p4all_win_col['key'], $p4all_win_custom_decoded );
						?>
							<td>
								<?php if ( $p4all_win_col['key'] === 'email' && $p4all_win_value !== '' ) : ?>
									<a href="mailto:<?php echo esc_attr( $p4all_win_value ); ?>">
										<?php echo esc_html( $p4all_win_value ); ?>
									</a>
								<?php else : ?>
									<?php echo esc_html( $p4all_win_value ); ?>
								<?php endif; ?>
							</td>
						<?php endforeach; ?>
						<td style="color:#646970;font-size:12px;">
							<?php echo esc_html( substr( (string) $p4all_win_row['created_at'], 0, 16 ) ); ?>
						</td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
							      style="display:inline;margin:0;"
							      onsubmit="return confirm(<?php echo wp_json_encode( __( 'Delete this entry?', 'pay4all-win' ) ); ?>);">
								<input type="hidden" name="action"  value="pay4all_win_delete_entry">
								<input type="hidden" name="contest" value="<?php echo (int) $contest_id; ?>">
								<input type="hidden" name="entry"   value="<?php echo (int) $p4all_win_row['id']; ?>">
								<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $p4all_win_delete_nonce ); ?>">
								<button type="submit" class="button-link-delete"
								        style="border:none;background:none;cursor:pointer;color:#d63638;padding:0;">
									<?php esc_html_e( 'Delete', 'pay4all-win' ); ?>
								</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>
	<?php endif; ?>
</div>

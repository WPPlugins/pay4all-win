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

$p4all_win_flag = isset( $_GET['draw'] ) ? sanitize_key( wp_unslash( (string) $_GET['draw'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flash.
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
		<table class="widefat striped">
			<thead>
				<tr>
					<th style="width:70px;"><?php esc_html_e( 'Rank', 'pay4all-win' ); ?></th>
					<th><?php esc_html_e( 'Name', 'pay4all-win' ); ?></th>
					<th><?php esc_html_e( 'E-mail', 'pay4all-win' ); ?></th>
					<th><?php esc_html_e( 'City', 'pay4all-win' ); ?></th>
					<th><?php esc_html_e( 'Country', 'pay4all-win' ); ?></th>
					<th style="width:140px;"><?php esc_html_e( 'Submitted', 'pay4all-win' ); ?></th>
					<th style="width:90px;"><?php esc_html_e( 'Actions', 'pay4all-win' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $entries as $p4all_win_row ) :
					$p4all_win_rank = isset( $p4all_win_row['winner_rank'] ) && $p4all_win_row['winner_rank'] !== null
						? (int) $p4all_win_row['winner_rank'] : 0;
					$p4all_win_delete_nonce = wp_create_nonce( 'pay4all_win_delete_entry_' . (int) $p4all_win_row['id'] );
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
						<td><?php echo esc_html( trim( ( (string) $p4all_win_row['firstname'] ) . ' ' . ( (string) $p4all_win_row['lastname'] ) ) ); ?></td>
						<td><a href="mailto:<?php echo esc_attr( (string) $p4all_win_row['email'] ); ?>">
							<?php echo esc_html( (string) $p4all_win_row['email'] ); ?>
						</a></td>
						<td><?php echo esc_html( (string) $p4all_win_row['city'] ); ?></td>
						<td><?php echo esc_html( (string) $p4all_win_row['country'] ); ?></td>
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
	<?php endif; ?>
</div>

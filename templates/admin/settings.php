<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** @var array<string,mixed> $settings */
/** @var bool                $show_languages_tab */
/** @var string[]            $supported_languages_all */
/** @var array<int,array{kind:string,label:string,description:string,placeholders:string[]}> $email_kinds */
/** @var string[]            $email_languages */
/** @var string              $email_primary_language */

use Pay4All\Win\Admin\Settings\Page as SettingsPage;
use Pay4All\Win\Services\Mailer as WinMailer;

$p4all_win_active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tab switch is a read-only UI toggle.
if ( ! in_array( $p4all_win_active_tab, [ 'general', 'languages', 'emails' ], true ) ) {
	$p4all_win_active_tab = 'general';
}
if ( $p4all_win_active_tab === 'languages' && ! $show_languages_tab ) {
	$p4all_win_active_tab = 'general';
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Pay4All WIN - Settings', 'pay4all-win' ); ?></h1>

	<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- flash from admin-post redirect. ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Settings saved.', 'pay4all-win' ); ?></p>
		</div>
	<?php endif; ?>

	<h2 class="nav-tab-wrapper">
		<a class="nav-tab <?php echo $p4all_win_active_tab === 'general' ? 'nav-tab-active' : ''; ?>"
		   href="<?php echo esc_url( add_query_arg( [ 'page' => 'pay4all-win-settings', 'tab' => 'general' ], admin_url( 'admin.php' ) ) ); ?>">
			<?php esc_html_e( 'General', 'pay4all-win' ); ?>
		</a>
		<?php if ( $show_languages_tab ) : ?>
			<a class="nav-tab <?php echo $p4all_win_active_tab === 'languages' ? 'nav-tab-active' : ''; ?>"
			   href="<?php echo esc_url( add_query_arg( [ 'page' => 'pay4all-win-settings', 'tab' => 'languages' ], admin_url( 'admin.php' ) ) ); ?>">
				<?php esc_html_e( 'Languages', 'pay4all-win' ); ?>
			</a>
		<?php endif; ?>
		<a class="nav-tab <?php echo $p4all_win_active_tab === 'emails' ? 'nav-tab-active' : ''; ?>"
		   href="<?php echo esc_url( add_query_arg( [ 'page' => 'pay4all-win-settings', 'tab' => 'emails' ], admin_url( 'admin.php' ) ) ); ?>">
			<?php esc_html_e( 'E-mails', 'pay4all-win' ); ?>
		</a>
	</h2>

	<?php
	// The General tab lays its cards and the docked preview out itself, so
	// it must not be capped at 780px like the single-column tabs.
	$p4all_win_form_style = 'margin-top:16px;';
	if ( $p4all_win_active_tab === 'emails' ) {
		$p4all_win_form_style .= 'max-width:1080px;';
	} elseif ( $p4all_win_active_tab !== 'general' ) {
		$p4all_win_form_style .= 'max-width:780px;';
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="<?php echo esc_attr( $p4all_win_form_style ); ?>">
		<input type="hidden" name="action" value="pay4all_win_save_settings">
		<input type="hidden" name="active_tab" value="<?php echo esc_attr( $p4all_win_active_tab ); ?>">
		<?php wp_nonce_field( SettingsPage::NONCE_ACTION, SettingsPage::NONCE_FIELD ); ?>

		<?php if ( $p4all_win_active_tab === 'general' ) : ?>

			<?php // Same two-column shell as Pay4All Shop's Couleur tab : the
			// settings live in cards on the left, the live preview docks on
			// the right from 1400px up and follows the scroll. Below that
			// width everything stacks and the preview lands at the bottom. ?>
			<div class="p4all-win-display-layout">
			<div class="p4all-win-sections">

				<section class="p4all-win-section">
					<h2><?php esc_html_e( 'Notifications', 'pay4all-win' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">
								<label for="pay4all_win_notify_email"><?php esc_html_e( 'Admin notification e-mail', 'pay4all-win' ); ?></label>
							</th>
							<td>
								<?php
								$p4all_win_notify_value = (string) $settings['notify_email'];
								if ( $p4all_win_notify_value === '' ) {
									$p4all_win_notify_value = (string) get_option( 'admin_email', '' );
								}
								?>
								<input type="email" class="regular-text" id="pay4all_win_notify_email"
								       name="notify_email"
								       value="<?php echo esc_attr( $p4all_win_notify_value ); ?>">
								<p class="description">
									<?php esc_html_e( 'Receives one e-mail per new contest entry. Defaults to the site admin e-mail. Leave empty to disable.', 'pay4all-win' ); ?>
								</p>
							</td>
						</tr>
					</table>
				</section>

				<section class="p4all-win-section">
					<h2><?php esc_html_e( 'Entry page', 'pay4all-win' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Colours of the standalone entry page reached by scanning the QR code.', 'pay4all-win' ); ?>
					</p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Default page background', 'pay4all-win' ); ?></th>
							<td>
								<input type="color" name="default_page_bg"
								       value="<?php echo esc_attr( (string) $settings['default_page_bg'] ); ?>">
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Default page text', 'pay4all-win' ); ?></th>
							<td>
								<input type="color" name="default_page_text"
								       value="<?php echo esc_attr( (string) $settings['default_page_text'] ); ?>">
								<p class="description">
									<?php esc_html_e( 'Text colour used on the standalone entry page (labels, titles, description).', 'pay4all-win' ); ?>
								</p>
							</td>
						</tr>
					</table>
				</section>

				<section class="p4all-win-section">
					<h2><?php esc_html_e( 'Buttons', 'pay4all-win' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Default button background', 'pay4all-win' ); ?></th>
							<td>
								<input type="color" name="default_button_bg"
								       value="<?php echo esc_attr( (string) $settings['default_button_bg'] ); ?>">
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Default button text', 'pay4all-win' ); ?></th>
							<td>
								<input type="color" name="default_button_text"
								       value="<?php echo esc_attr( (string) $settings['default_button_text'] ); ?>">
							</td>
						</tr>
					</table>
				</section>

				<section class="p4all-win-section">
					<h2><?php esc_html_e( 'Uninstall', 'pay4all-win' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Data', 'pay4all-win' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="uninstall_delete_data" value="1"
									       <?php checked( ! empty( $settings['uninstall_delete_data'] ) ); ?>>
									<?php esc_html_e( 'Delete contests, entries and settings when the plugin is uninstalled', 'pay4all-win' ); ?>
								</label>
								<p class="description">
									<?php esc_html_e( 'Off by default. Turn on only if you want a clean removal (no recovery afterwards).', 'pay4all-win' ); ?>
								</p>
							</td>
						</tr>
					</table>
				</section>

			</div><?php // .p4all-win-sections ?>

			<?php // ---- Live preview of the public entry form. -------------
			// A static mock-up, not an iframe : the merchant is judging the
			// colours, and rendering a real contest meant a network round
			// trip on every single colour change. admin.js repaints the
			// blocks below straight from the four colour inputs, so the
			// feedback is instant and no contest has to exist yet. Same
			// approach as Pay4All Shop's Couleur tab. ?>
			<div class="p4all-win-preview-dock">
				<h2><?php esc_html_e( 'Contest form preview', 'pay4all-win' ); ?></h2>

				<div id="p4all-win-color-preview" class="p4all-win-preview">
					<h3 class="pv-title"><?php esc_html_e( 'Contest', 'pay4all-win' ); ?></h3>
					<p class="pv-lead"><strong><?php esc_html_e( 'Create a giveaway in 2 minutes', 'pay4all-win' ); ?></strong></p>
					<p class="pv-desc"><?php esc_html_e( 'Increase the click-through rate on your ads by redirecting your visitors to a giveaway.', 'pay4all-win' ); ?></p>

					<div class="pv-grid">
						<div>
							<label class="pv-label" for="p4all-win-pv-firstname"><?php esc_html_e( 'First name', 'pay4all-win' ); ?> *</label>
							<input class="pv-input" id="p4all-win-pv-firstname" type="text" value="" disabled>
						</div>
						<div>
							<label class="pv-label" for="p4all-win-pv-lastname"><?php esc_html_e( 'Last name', 'pay4all-win' ); ?> *</label>
							<input class="pv-input" id="p4all-win-pv-lastname" type="text" value="" disabled>
						</div>
					</div>

					<label class="pv-label" for="p4all-win-pv-email"><?php esc_html_e( 'E-mail', 'pay4all-win' ); ?> *</label>
					<input class="pv-input" id="p4all-win-pv-email" type="email" value="" disabled>

					<label class="pv-label" for="p4all-win-pv-question"><?php esc_html_e( 'What is the best plugin for an e-commerce?', 'pay4all-win' ); ?> *</label>
					<textarea class="pv-input pv-textarea" id="p4all-win-pv-question" rows="3" disabled></textarea>

					<label class="pv-checkbox">
						<input type="checkbox" disabled>
						<span><?php esc_html_e( 'By entering the contest, you accept our Terms and Conditions and our Privacy Policy. Your e-mail address may also be used to send you occasional offers for similar products or services. You may object at any time.', 'pay4all-win' ); ?> *</span>
					</label>

					<label class="pv-label" for="p4all-win-pv-website"><?php esc_html_e( 'Website', 'pay4all-win' ); ?></label>
					<input class="pv-input" id="p4all-win-pv-website" type="text" value="" disabled>

					<button type="button" class="pv-submit" disabled><?php esc_html_e( "I'm trying my luck", 'pay4all-win' ); ?></button>
				</div>
			</div><?php // .p4all-win-preview-dock ?>
			</div><?php // .p4all-win-display-layout ?>

		<?php elseif ( $p4all_win_active_tab === 'emails' ) :
			// The E-mails tab renders TWO independent forms : the test-send
			// card up top (its own admin-post action) and the templates
			// override form. Close the outer save form here so no <form>
			// gets nested (invalid HTML), and set a flag so the outer
			// submit button + </form> block at the bottom is skipped.
			$p4all_win_emails_owns_forms = true;
			?>
			</form>

			<?php // Shared max-width wrapper so all three cards (test-send,
			// sending, template overrides) render at exactly the same width
			// regardless of whether they sit at .wrap level or inside a form. ?>
			<div class="p4all-win-email-wrap" style="max-width:1080px;">

			<?php
				$p4all_win_stored_emails = isset( $settings['email_templates'] ) && is_array( $settings['email_templates'] )
					? $settings['email_templates']
					: [];
				$p4all_win_lang_labels_bar = [
					'fr' => __( 'French',  'pay4all-win' ),
					'de' => __( 'German',  'pay4all-win' ),
					'it' => __( 'Italian', 'pay4all-win' ),
					'en' => __( 'English', 'pay4all-win' ),
					'es' => __( 'Spanish', 'pay4all-win' ),
				];
				$p4all_win_test_flash_key = 'pay4all_win_test_email_result_' . get_current_user_id();
				$p4all_win_test_flash     = get_transient( $p4all_win_test_flash_key );
				if ( $p4all_win_test_flash ) { delete_transient( $p4all_win_test_flash_key ); }
				$p4all_win_test_default_to = (string) get_option( 'admin_email' );
				$p4all_win_kind_label_by = [];
				foreach ( $email_kinds as $p4all_win_k_meta ) {
					$p4all_win_kind_label_by[ (string) $p4all_win_k_meta['kind'] ] = (string) $p4all_win_k_meta['label'];
				}
			?>

			<section class="p4all-win-email-testsend" style="margin:20px 0;padding:14px 16px;background:#fff;border:1px solid #dcdcde;border-radius:6px;">
				<h2 style="margin-top:0;"><?php esc_html_e( 'Test sending', 'pay4all-win' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'E-mails are sent from the WordPress account. For better deliverability, use an SMTP service.', 'pay4all-win' ); ?>
				</p>
				<p class="description">
					<?php esc_html_e( 'A dummy e-mail is generated with a demo context ("TEST" prefix). No real entry is created and no participant is notified.', 'pay4all-win' ); ?>
				</p>

				<?php if ( is_array( $p4all_win_test_flash ) ) :
					$p4all_win_flash_type   = (string) ( $p4all_win_test_flash['type'] ?? '' );
					$p4all_win_flash_label  = $p4all_win_kind_label_by[ $p4all_win_flash_type ] ?? $p4all_win_flash_type;
					if ( ! empty( $p4all_win_test_flash['ok'] ) ) : ?>
						<div class="notice notice-success is-dismissible" style="margin:14px 0;">
							<p><?php echo esc_html( sprintf(
								/* translators: 1: template name, 2: recipient e-mail */
								__( 'Test e-mail "%1$s" sent to %2$s.', 'pay4all-win' ),
								$p4all_win_flash_label,
								(string) ( $p4all_win_test_flash['to'] ?? '' )
							) ); ?></p>
						</div>
					<?php else : ?>
						<div class="notice notice-error is-dismissible" style="margin:14px 0;">
							<p>
								<?php echo esc_html( __( 'Failed to send the test e-mail.', 'pay4all-win' ) ); ?>
								<?php if ( ! empty( $p4all_win_test_flash['reason'] ) ) : ?>
									- <?php echo esc_html( (string) $p4all_win_test_flash['reason'] ); ?>
								<?php endif; ?>
							</p>
						</div>
					<?php endif; ?>
				<?php endif; ?>

				<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="p4all-win-test-email-form">
					<?php wp_nonce_field( 'pay4all_win_send_test_email', '_p4all_win_test_email_nonce' ); ?>
					<input type="hidden" name="action" value="pay4all_win_send_test_email">

					<table class="form-table" style="margin-top:0;">
						<tr>
							<th>
								<label for="p4all_win_test_recipient"><?php esc_html_e( 'Recipient', 'pay4all-win' ); ?></label>
							</th>
							<td>
								<input type="email" id="p4all_win_test_recipient" name="recipient"
								       value="<?php echo esc_attr( $p4all_win_test_default_to ); ?>"
								       class="regular-text" required>
								<p class="description"><?php esc_html_e( 'Address to which each test e-mail is sent.', 'pay4all-win' ); ?></p>
							</td>
						</tr>
					</table>

					<table class="widefat striped" style="margin-top:8px;">
						<thead>
							<tr>
								<th><?php esc_html_e( 'E-mail', 'pay4all-win' ); ?></th>
								<th style="width:200px;text-align:right;"><?php esc_html_e( 'Action', 'pay4all-win' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $email_kinds as $p4all_win_row_kind ) : ?>
								<tr>
									<td><?php echo esc_html( (string) $p4all_win_row_kind['label'] ); ?></td>
									<td style="text-align:right;">
										<button type="submit" name="type" value="<?php echo esc_attr( (string) $p4all_win_row_kind['kind'] ); ?>"
										        class="button button-secondary">
											<?php esc_html_e( 'Send a test', 'pay4all-win' ); ?>
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</form>
			</section>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="pay4all_win_save_settings">
				<input type="hidden" name="active_tab" value="emails">
				<?php wp_nonce_field( SettingsPage::NONCE_ACTION, SettingsPage::NONCE_FIELD ); ?>

			<?php
				$p4all_win_batch_size  = (int) ( $settings['results_batch_size']  ?? 20 );
				$p4all_win_batch_delay = (int) ( $settings['results_batch_delay'] ?? 15 );
			?>
			<section class="p4all-win-email-sending" style="margin:20px 0;padding:14px 16px;background:#fff;border:1px solid #dcdcde;border-radius:6px;">
				<h2 style="margin-top:0;"><?php esc_html_e( 'Sending', 'pay4all-win' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Throttle the « Results broadcast » spooler. When you tick « Notify all participants » on the draw screen, recipients are enqueued into a WP-cron worker that drains one batch every N minutes, so a 10 000-entry contest stays under your SMTP quota and does not time out the request.', 'pay4all-win' ); ?>
				</p>
				<table class="form-table">
					<tr>
						<th>
							<label for="p4all_win_results_batch_size"><?php esc_html_e( 'E-mails per batch', 'pay4all-win' ); ?></label>
						</th>
						<td>
							<input id="p4all_win_results_batch_size" type="number" min="1" max="500"
							       name="results_batch_size"
							       value="<?php echo esc_attr( (string) $p4all_win_batch_size ); ?>"
							       class="small-text">
						</td>
					</tr>
					<tr>
						<th>
							<label for="p4all_win_results_batch_delay"><?php esc_html_e( 'Minutes between batches', 'pay4all-win' ); ?></label>
						</th>
						<td>
							<input id="p4all_win_results_batch_delay" type="number" min="1" max="1440"
							       name="results_batch_delay"
							       value="<?php echo esc_attr( (string) $p4all_win_batch_delay ); ?>"
							       class="small-text">
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Estimated 24h throughput', 'pay4all-win' ); ?></th>
						<td>
							<strong id="p4all_win_batch_projection" style="font-size:1.1em;"></strong>
							<div id="p4all_win_batch_quota_warning"
							     style="display:none;margin-top:8px;padding:8px 12px;background:#fff8e5;border-left:4px solid #f0b849;color:#8a5a00;font-size:13px;line-height:1.4;max-width:640px;">
								<?php esc_html_e( 'This volume exceeds 500 e-mails per 24h. Most shared hosts and free SMTP relays cap outgoing mail at 500/day.', 'pay4all-win' ); ?>
							</div>
						</td>
					</tr>
				</table>
				<script>
				(function () {
					var size  = document.getElementById('p4all_win_results_batch_size');
					var delay = document.getElementById('p4all_win_results_batch_delay');
					var out   = document.getElementById('p4all_win_batch_projection');
					var warn  = document.getElementById('p4all_win_batch_quota_warning');
					var tpl   = <?php
						/* translators: %s = formatted number of e-mails sent in 24 hours (e.g. « 1920 »). */
						echo wp_json_encode( __( '%s e-mails / 24h', 'pay4all-win' ) );
					?>;
					function fmt(n) { return (n | 0).toLocaleString(); }
					function recompute() {
						var s = parseInt(size.value, 10);
						var d = parseInt(delay.value, 10);
						if (isNaN(s) || s < 1 || isNaN(d) || d < 1) {
							out.textContent = '-';
							if (warn) { warn.style.display = 'none'; }
							return;
						}
						var per24h = Math.floor((s / d) * 60 * 24);
						out.textContent = tpl.replace('%s', fmt(per24h));
						if (warn) { warn.style.display = per24h > 500 ? 'block' : 'none'; }
					}
					size.addEventListener('input',  recompute);
					delay.addEventListener('input', recompute);
					recompute();
				})();
				</script>
			</section>

			<p style="max-width:900px;color:#555;">
				<?php esc_html_e( 'Customise the transactional e-mails Pay4All WIN sends. Leaving a subject or body empty falls back to the shipped default in that language. Placeholders like {title} or {firstname} are replaced at send time.', 'pay4all-win' ); ?>
			</p>

			<?php foreach ( $email_kinds as $p4all_win_kind ) :
				$p4all_win_k = (string) $p4all_win_kind['kind'];
			?>
				<div class="p4all-win-email-kind" style="margin:20px 0;padding:14px 16px;background:#fff;border:1px solid #dcdcde;border-radius:6px;">
					<h3 style="margin:0 0 4px;"><?php echo esc_html( $p4all_win_kind['label'] ); ?></h3>
					<p class="description" style="margin-top:0;color:#666;">
						<?php echo esc_html( $p4all_win_kind['description'] ); ?>
					</p>
					<p class="description" style="margin-top:6px;">
						<strong><?php esc_html_e( 'Available placeholders:', 'pay4all-win' ); ?></strong>
						<code><?php echo esc_html( implode( '  ', $p4all_win_kind['placeholders'] ) ); ?></code>
					</p>

					<?php // Language sub-tabs - pill row on top, panels below. ?>
					<div class="p4all-win-email-langs" data-primary="<?php echo esc_attr( $email_primary_language ); ?>" style="margin-top:12px;">
						<div class="p4all-win-email-langs__bar" style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px;">
							<?php foreach ( $email_languages as $p4all_win_lang ) : ?>
								<button type="button"
								        class="button p4all-win-email-lang-btn <?php echo $p4all_win_lang === $email_primary_language ? 'button-primary' : ''; ?>"
								        data-target="p4all-win-email-<?php echo esc_attr( $p4all_win_k . '-' . $p4all_win_lang ); ?>">
									<?php echo esc_html( $p4all_win_lang_labels_bar[ $p4all_win_lang ] ?? strtoupper( $p4all_win_lang ) ); ?>
									<em>(<?php echo esc_html( $p4all_win_lang ); ?>)</em>
								</button>
							<?php endforeach; ?>
						</div>

						<?php foreach ( $email_languages as $p4all_win_lang ) :
							$p4all_win_subj_default = WinMailer::default_subject( $p4all_win_k, $p4all_win_lang );
							$p4all_win_body_default = WinMailer::default_body( $p4all_win_k, $p4all_win_lang );
							// Prefill : merchant override wins ; otherwise show
							// the shipped default in the field so the merchant
							// starts from something concrete to edit.
							$p4all_win_subj_val  = isset( $p4all_win_stored_emails[ $p4all_win_k ][ $p4all_win_lang ]['subject'] )
								&& (string) $p4all_win_stored_emails[ $p4all_win_k ][ $p4all_win_lang ]['subject'] !== ''
									? (string) $p4all_win_stored_emails[ $p4all_win_k ][ $p4all_win_lang ]['subject']
									: $p4all_win_subj_default;
							$p4all_win_body_val  = isset( $p4all_win_stored_emails[ $p4all_win_k ][ $p4all_win_lang ]['body'] )
								&& (string) $p4all_win_stored_emails[ $p4all_win_k ][ $p4all_win_lang ]['body'] !== ''
									? (string) $p4all_win_stored_emails[ $p4all_win_k ][ $p4all_win_lang ]['body']
									: $p4all_win_body_default;
							$p4all_win_is_visible = ( $p4all_win_lang === $email_primary_language );
						?>
							<div id="p4all-win-email-<?php echo esc_attr( $p4all_win_k . '-' . $p4all_win_lang ); ?>"
							     class="p4all-win-email-panel"
							     data-lang="<?php echo esc_attr( $p4all_win_lang ); ?>"
							     <?php echo $p4all_win_is_visible ? '' : 'hidden'; ?>>

								<p style="margin:4px 0 4px;">
									<label style="font-weight:600;">
										<?php esc_html_e( 'Subject', 'pay4all-win' ); ?>
									</label>
								</p>
								<input type="text"
								       name="emails[<?php echo esc_attr( $p4all_win_k ); ?>][<?php echo esc_attr( $p4all_win_lang ); ?>][subject]"
								       value="<?php echo esc_attr( $p4all_win_subj_val ); ?>"
								       placeholder="<?php echo esc_attr( $p4all_win_subj_default ); ?>"
								       class="regular-text" style="width:100%;max-width:640px;">

								<p style="margin:14px 0 4px;">
									<label style="font-weight:600;">
										<?php esc_html_e( 'HTML body', 'pay4all-win' ); ?>
									</label>
								</p>
								<textarea name="emails[<?php echo esc_attr( $p4all_win_k ); ?>][<?php echo esc_attr( $p4all_win_lang ); ?>][body]"
								          rows="10"
								          class="large-text code"
								          style="font-family:Menlo,Consolas,monospace;font-size:12px;line-height:1.4;"
								          placeholder="<?php echo esc_attr( $p4all_win_body_default ); ?>"><?php echo esc_textarea( $p4all_win_body_val ); ?></textarea>

								<p class="description">
									<?php esc_html_e( 'Prefilled with the shipped default - edit here to override it for this language.', 'pay4all-win' ); ?>
								</p>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>

			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save e-mail templates', 'pay4all-win' ); ?></button>
			</p>
			</form>

			<script>
			(function () {
				// Language pill row for the E-mails tab : clicking a pill
				// shows the matching subject / body panel inside the SAME
				// « kind » block and hides the others. Delegated so it
				// covers every kind block without per-block wiring.
				document.addEventListener('click', function (e) {
					var btn = e.target.closest('.p4all-win-email-lang-btn');
					if (!btn) { return; }
					e.preventDefault();
					var langs = btn.closest('.p4all-win-email-langs');
					if (!langs) { return; }
					var targetId = btn.getAttribute('data-target');
					// Reset every pill / panel inside this kind block.
					langs.querySelectorAll('.p4all-win-email-lang-btn').forEach(function (b) {
						b.classList.remove('button-primary');
					});
					langs.querySelectorAll('.p4all-win-email-panel').forEach(function (p) {
						p.hidden = true;
					});
					// Activate the picked one.
					btn.classList.add('button-primary');
					var panel = document.getElementById(targetId);
					if (panel) { panel.hidden = false; }
				});
			})();
			</script>

			</div><?php // /.p4all-win-email-wrap ?>

		<?php elseif ( $p4all_win_active_tab === 'languages' ) : ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enabled languages', 'pay4all-win' ); ?></th>
					<td>
						<?php foreach ( $supported_languages_all as $p4all_win_code ) :
							$p4all_win_is_on = in_array( $p4all_win_code, (array) $settings['supported_languages'], true );
						?>
							<label style="margin-right:14px;">
								<input type="checkbox" name="supported_languages[]"
								       value="<?php echo esc_attr( $p4all_win_code ); ?>"
								       <?php checked( $p4all_win_is_on ); ?>>
								<?php echo esc_html( strtoupper( $p4all_win_code ) ); ?>
							</label>
						<?php endforeach; ?>
						<p class="description">
							<?php esc_html_e( 'Pick at least one language. Each contest can then set a title and description per enabled language.', 'pay4all-win' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="pay4all_win_primary_language"><?php esc_html_e( 'Primary language', 'pay4all-win' ); ?></label>
					</th>
					<td>
						<select id="pay4all_win_primary_language" name="primary_language">
							<?php foreach ( $supported_languages_all as $p4all_win_code ) : ?>
								<option value="<?php echo esc_attr( $p4all_win_code ); ?>"
								        <?php selected( (string) $settings['primary_language'], $p4all_win_code ); ?>>
									<?php echo esc_html( strtoupper( $p4all_win_code ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'Used as fallback when a contest is missing a translation.', 'pay4all-win' ); ?>
						</p>
					</td>
				</tr>
			</table>

		<?php endif; ?>

		<?php if ( empty( $p4all_win_emails_owns_forms ) ) : ?>
			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'pay4all-win' ); ?></button>
			</p>
		</form>
		<?php endif; ?>

</div>

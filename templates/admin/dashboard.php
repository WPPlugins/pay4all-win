<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

use Pay4All\Win\Admin\Dashboard\Page as DashPage;
use Pay4All\Win\Admin\Menu;
use Pay4All\Win\PostTypes;

$p4all_win_total     = DashPage::count_contests( 'any' );
$p4all_win_published = DashPage::count_contests( 'publish' );
$p4all_win_drafts    = DashPage::count_contests( 'draft' );
?>
<div class="wrap p4all-win-dashboard">
	<h1><?php esc_html_e( 'Pay4All WIN - Dashboard', 'pay4all-win' ); ?></h1>

	<p style="max-width:780px;color:#555;">
		<?php esc_html_e( 'Create multilingual online contests, share them by shortcode or QR code, and draw random winners in one click. Standalone: no WooCommerce required.', 'pay4all-win' ); ?>
	</p>

	<div class="p4all-win-metrics" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;max-width:900px;margin-top:14px;">
		<div class="p4all-win-metric">
			<div class="label"><?php esc_html_e( 'Contests', 'pay4all-win' ); ?></div>
			<div class="value"><?php echo (int) $p4all_win_total; ?></div>
		</div>
		<div class="p4all-win-metric">
			<div class="label"><?php esc_html_e( 'Published', 'pay4all-win' ); ?></div>
			<div class="value"><?php echo (int) $p4all_win_published; ?></div>
		</div>
		<div class="p4all-win-metric">
			<div class="label"><?php esc_html_e( 'Drafts', 'pay4all-win' ); ?></div>
			<div class="value"><?php echo (int) $p4all_win_drafts; ?></div>
		</div>
	</div>

	<p style="margin-top:20px;">
		<a class="button button-primary button-hero"
		   href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . PostTypes::CONTEST ) ); ?>">
			<?php esc_html_e( 'Create a new contest', 'pay4all-win' ); ?>
		</a>
		<a class="button" style="margin-left:8px;"
		   href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . PostTypes::CONTEST ) ); ?>">
			<?php esc_html_e( 'Manage contests', 'pay4all-win' ); ?>
		</a>
		<a class="button" style="margin-left:8px;"
		   href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SETTINGS ) ); ?>">
			<?php esc_html_e( 'Settings', 'pay4all-win' ); ?>
		</a>
	</p>
</div>

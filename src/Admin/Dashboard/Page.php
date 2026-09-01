<?php
namespace Pay4All\Win\Admin\Dashboard;

use Pay4All\Win\PostTypes;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Page {

	public static function register() : void {}

	public static function render() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'pay4all-win' ) );
		}
		include P4ALL_WIN_PATH . 'templates/admin/dashboard.php';
	}

	public static function count_contests( string $status = 'any' ) : int {
		$q = new \WP_Query( [
			'post_type'      => PostTypes::CONTEST,
			'post_status'    => $status,
			'posts_per_page' => 1,
			'no_found_rows'  => false,
			'fields'         => 'ids',
		] );
		return (int) $q->found_posts;
	}
}

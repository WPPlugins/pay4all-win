<?php
namespace Pay4All\Win;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Deactivator {

	public static function deactivate() : void {
		flush_rewrite_rules();
	}
}

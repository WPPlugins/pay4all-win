<?php
namespace Pay4All\Win;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Main plugin bootstrap. Wires every subsystem.
 */
final class Plugin {

	/** @var Plugin|null */
	private static $instance = null;

	/** @var bool */
	private $booted = false;

	public static function instance() : Plugin {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function boot() : void {
		if ( $this->booted ) { return; }
		$this->booted = true;

		I18n::register();
		PostTypes::register();

		if ( is_admin() ) {
			Admin\Assets::register();
			Admin\Menu::register();
			Admin\PluginDetails::register();
			Admin\PostStates::register();
			Admin\Dashboard\Page::register();
			Admin\Settings\Page::register();
			Admin\Contests\Editor::register();
			Admin\Contests\ListTable::register();
			Admin\Entries\Page::register();
			Admin\Entries\Csv::register();
			Admin\Help\Page::register();
			Admin\AddOns\Page::register();
		}

		// Frontend + AJAX (registered on every request : shortcodes may be
		// rendered by REST previews, and the ajax action must exist for
		// logged-out visitors too).
		// Cron-backed results-broadcast spooler. Registered on every
		// request so a cron tick fired outside of admin context still
		// finds its callback.
		Services\ResultsBroadcastQueue::register();

		Frontend\Assets::register();
		Frontend\Shortcode::register();
		Frontend\ShortcodeQr::register();
		Frontend\Endpoint::register();
		Frontend\Submission::register();
		Lib\QrRenderer::register();

		// Safety net for file-copy upgrades that skip the activation hook :
		// if the DB version marker is missing or stale, re-run the installer.
		self::ensure_schema();
	}

	private static function ensure_schema() : void {
		$target    = (string) Activator::DB_VERSION;
		$installed = (string) get_option( 'pay4all_win_db_version', '' );
		if ( $installed === $target ) { return; }
		Activator::install_entries_table();
		update_option( 'pay4all_win_db_version', $target, false );
	}
}

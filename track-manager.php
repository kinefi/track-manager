<?php
/**
 * Plugin Name:       Track Manager
 * Plugin URI:        https://github.com/kinefi/track-manager
 * Update URI:        https://github.com/kinefi/track-manager
 * Description:       Manage music catalogs with Tracks, Albums, and Tours using native Gutenberg blocks, chord-synced lyrics, multi-tab videos, and rich educational/press materials.
 * Version:           1.12.0
 * Requires at least: 7.1
 * Requires PHP:      8.4
 * Author:            kinefi
 * Author URI:        https://github.com/kinefi
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       track-manager
 * Domain Path:       /languages
 */

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TM_VERSION', '1.12.0' );
define( 'TM_PLUGIN_FILE', __FILE__ );
define( 'TM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'TrackManager\\';
		if ( ! str_starts_with( $class, $prefix ) ) {
			return;
		}

		$relative_class = substr( $class, strlen( $prefix ) );
		$file           = TM_PLUGIN_DIR . 'includes/' . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);

final class Plugin {
	private static ?self $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		( new I18n() )->register();
		( new Assets() )->register();
		( new AdminMenu() )->register();
		( new PostTypes() )->register();
		( new PostMeta() )->register();
		( new BlockRegistrar() )->register();
		( new FeedbackHandler() )->register();
		( new ThemeTitle() )->register();
		( new Lists() )->register();
		( new Playlist() )->register();
		( new PageTemplate() )->register();
		( new Permissions() )->register();
		( new Updater() )->register();
		( new Migration() )->register();
	}
}

Plugin::instance();

register_activation_hook(
	TM_PLUGIN_FILE,
	static function (): void {
		( new PostTypes() )->register_types();
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	TM_PLUGIN_FILE,
	static function (): void {
		flush_rewrite_rules();
	}
);

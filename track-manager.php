<?php
/**
 * Plugin Name:       Track Manager
 * Plugin URI:        https://github.com/kinefi/track-manager
 * Description:       Manage music catalogs with Tracks, Albums, and Tours using native Gutenberg blocks, chord-synced lyrics, multi-tab videos, and rich educational/press materials.
 * Version:           1.1.0
 * Requires at least: 7.1
 * Requires PHP:      8.4
 * Author:            kinefi
 * Author URI:        https://github.com/kinefi
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       track-manager
 * Domain Path:       /languages
 */

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TM_VERSION', '1.1.0' );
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
		add_action( 'init', [ $this, 'load_textdomain' ] );

		( new AdminMenu() )->register();
		( new PostTypes() )->register();
		( new MetaBoxes() )->register();
		( new BlockRegistrar() )->register();
		( new FeedbackHandler() )->register();

		add_action( 'wp_enqueue_scripts', [ $this, 'register_frontend_assets' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
	}

	public function load_textdomain(): void {
		load_plugin_textdomain(
			'track-manager',
			false,
			dirname( plugin_basename( TM_PLUGIN_FILE ) ) . '/languages'
		);
	}

	public function register_frontend_assets(): void {
		wp_register_style(
			'tm-google-fonts',
			'https://fonts.googleapis.com/css2?family=Fredoka:wght@600;700&family=Quicksand:wght@400;500;600;700&display=swap',
			[],
			null
		);

		wp_register_style(
			'tm-frontend',
			TM_PLUGIN_URL . 'assets/css/frontend.css',
			[ 'tm-google-fonts' ],
			TM_VERSION
		);

		wp_register_script(
			'tm-frontend',
			TM_PLUGIN_URL . 'assets/js/frontend.js',
			[],
			TM_VERSION,
			true
		);

		wp_localize_script(
			'tm-frontend',
			'tmConfig',
			[
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( 'tm_feedback_nonce' ),
				'copiedText'    => __( 'Kopyalandı!', 'track-manager' ),
				'copyText'      => __( 'Kopyala', 'track-manager' ),
				'linkCopied'    => __( 'Bağlantı panoya kopyalandı!', 'track-manager' ),
				'igCopied'      => __( 'Sayfa bağlantısı kopyalandı, Instagram\'da paylaşabilirsiniz!', 'track-manager' ),
				'feedbackSaved' => __( 'Görüşünüz için teşekkür ederiz!', 'track-manager' ),
				'feedbackError' => __( 'Gönderim sırasında bir hata oluştu. Lütfen tekrar deneyin.', 'track-manager' ),
			]
		);
	}

	public function enqueue_admin_assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		$is_tm_cpt      = in_array( $screen->post_type, [ 'tm_track', 'tm_album', 'tm_tour' ], true );
		$is_tm_settings = str_contains( $screen->id, 'tm-settings' );

		if ( ! $is_tm_cpt && ! $is_tm_settings ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'tm-admin',
			TM_PLUGIN_URL . 'assets/css/admin.css',
			[],
			TM_VERSION
		);

		wp_enqueue_script(
			'tm-admin',
			TM_PLUGIN_URL . 'assets/js/admin-meta.js',
			[ 'jquery' ],
			TM_VERSION,
			true
		);

		wp_localize_script(
			'tm-admin',
			'tmAdminL10n',
			[
				'selectFile' => __( 'Dosya Seç', 'track-manager' ),
				'useFile'    => __( 'Bu Dosyayı Kullan', 'track-manager' ),
				'remove'     => __( 'Kaldır', 'track-manager' ),
			]
		);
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

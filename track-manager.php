<?php
/**
 * Plugin Name:       Track Manager
 * Plugin URI:        https://github.com/kinefi/track-manager
 * Description:       Manage music catalogs with Tracks, Albums, and Tours using native Gutenberg blocks, in-editor card builders, chord-synced lyrics, multi-tab videos, and rich educational/press materials.
 * Version:           1.3.0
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

define( 'TM_VERSION', '1.3.0' );
define( 'TM_PLUGIN_FILE', __FILE__ );
define( 'TM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'TrackManager\';
		if ( ! str_starts_with( $class, $prefix ) ) {
			return;
		}

		$relative_class = substr( $class, strlen( $prefix ) );
		$file           = TM_PLUGIN_DIR . 'includes/' . str_replace( '\', '/', $relative_class ) . '.php';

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
		( new PostMeta() )->register();
		( new BlockRegistrar() )->register();
		( new FeedbackHandler() )->register();

		add_action( 'wp_enqueue_scripts', [ $this, 'register_frontend_assets' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_block_editor_assets' ] );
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
				'igCopied'      => __( 'Sayfa bağlantısı kopyalandı, Instagram'da paylaşabilirsiniz!', 'track-manager' ),
				'feedbackSaved' => __( 'Görüşünüz için teşekkür ederiz!', 'track-manager' ),
				'feedbackError' => __( 'Gönderim sırasında bir hata oluştu. Lütfen tekrar deneyin.', 'track-manager' ),
			]
		);
	}

	public function enqueue_block_editor_assets(): void {
		$settings = AdminMenu::get_settings();

		wp_enqueue_style(
			'tm-google-fonts',
			'https://fonts.googleapis.com/css2?family=Fredoka:wght@600;700&family=Quicksand:wght@400;500;600;700&display=swap',
			[],
			null
		);

		wp_enqueue_style(
			'tm-frontend',
			TM_PLUGIN_URL . 'assets/css/frontend.css',
			[ 'tm-google-fonts' ],
			TM_VERSION
		);

		wp_enqueue_style(
			'tm-editor',
			TM_PLUGIN_URL . 'assets/css/editor.css',
			[ 'wp-edit-blocks' ],
			TM_VERSION
		);

		wp_register_script(
			'tm-editor-shared',
			'',
			[],
			TM_VERSION,
			true
		);
		wp_enqueue_script( 'tm-editor-shared' );

		wp_localize_script(
			'tm-editor-shared',
			'tmEditorDefaults',
			[
				'defaultHeroBg'         => $settings['default_hero_bg'],
				'accentColor'           => $settings['accent_color'],
				'surfaceCream'          => $settings['surface_cream'],
				'surfacePeach'          => $settings['surface_peach'],
				'defaultMaterialsTitle' => $settings['default_materials_title'],
				'defaultBooksAllUrl'    => $settings['default_books_all_url'],
				'defaultGamesAllUrl'    => $settings['default_games_all_url'],
				'defaultTracksAllUrl'   => $settings['default_tracks_all_url'],
				'defaultActivitiesUrl'  => $settings['default_activities_url'],
				'defaultRhythmUrl'      => $settings['default_rhythm_url'],
				'defaultPianoUrl'       => $settings['default_piano_url'],
				'defaultMelodicaUrl'    => $settings['default_melodica_url'],
				'defaultKaraokeUrl'     => $settings['default_karaoke_url'],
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

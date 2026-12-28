<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All handles are registered on "init" so block.json can reference them on the front end, in wp-admin and
 * inside the iframed editor canvas.
 */
final readonly class Assets {
	public function register(): void {
		add_action( 'init', [ $this, 'register_assets' ], 5 );
	}

	public function register_assets(): void {
		wp_register_style( 'tm-fonts', TM_PLUGIN_URL . 'assets/css/fonts.css', [], TM_VERSION );
		wp_register_style( 'tm-frontend', TM_PLUGIN_URL . 'assets/css/frontend.css', [ 'tm-fonts' ], TM_VERSION );
		wp_register_style( 'tm-editor', TM_PLUGIN_URL . 'assets/css/editor.css', [ 'tm-frontend' ], TM_VERSION );

		wp_register_script( 'tm-frontend', TM_PLUGIN_URL . 'assets/js/frontend.js', [], TM_VERSION, true );
		wp_register_script( 'tm-catalog', TM_PLUGIN_URL . 'assets/js/catalog.js', [], TM_VERSION, true );
		// Uses the catalogue's Turkish-friendly search.
		wp_register_script( 'tm-playlist', TM_PLUGIN_URL . 'assets/js/playlist.js', [ 'tm-catalog' ], TM_VERSION, true );
		wp_localize_script(
			'tm-frontend',
			'tmConfig',
			[
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'copiedText'    => __( 'Kopyalandı!', 'track-manager' ),
				'linkCopied'    => __( 'Bağlantı kopyalandı!', 'track-manager' ),
				'signalCopied'  => __( "Bağlantı kopyalandı, Signal'de yapıştırabilirsiniz.", 'track-manager' ),
				'feedbackSaved' => __( 'Görüşünüz için teşekkür ederiz!', 'track-manager' ),
				'feedbackError' => __( 'Gönderim sırasında bir hata oluştu. Lütfen tekrar deneyin.', 'track-manager' ),
			]
		);
	}
}

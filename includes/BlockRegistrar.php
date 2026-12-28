<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final readonly class BlockRegistrar {
	public function register(): void {
		add_filter( 'block_categories_all', [ $this, 'register_category' ] );
		add_action( 'init', [ $this, 'register_blocks' ] );
	}

	public function register_category( array $categories ): array {
		array_unshift(
			$categories,
			[
				'slug'  => 'track-manager',
				'title' => __( 'Track Manager', 'track-manager' ),
			]
		);
		return $categories;
	}

	public function register_blocks(): void {
		$settings = AdminMenu::get_settings();

		// Data shared by the editor scripts.
		wp_register_script( 'tm-editor-shared', false, [], TM_VERSION, true );
		wp_add_inline_script(
			'tm-editor-shared',
			'window.tmEditorDefaults = ' . wp_json_encode(
				[
					'defaultHeroBg'         => $settings['default_hero_bg'],
					'defaultMaterialsTitle' => $settings['default_materials_title'],
					'defaultBookDesc'       => $settings['default_book_desc'],
					'defaultBooksAllUrl'    => $settings['default_books_all_url'],
					'defaultGamesAllUrl'    => $settings['default_games_all_url'],
					'defaultActivitiesUrl'  => $settings['default_activities_url'],
					'defaultRhythmUrl'      => $settings['default_rhythm_url'],
					'defaultPianoUrl'       => $settings['default_piano_url'],
					'defaultMelodicaUrl'    => $settings['default_melodica_url'],
					'defaultKaraokeUrl'     => $settings['default_karaoke_url'],
					'showFeedback'          => (bool) $settings['show_feedback_default'],
					'sectionTitles'         => Lists::titles(),
					'canEditLists'          => current_user_can( 'manage_tm_lists' ),
					'canAddAlbum'           => current_user_can( 'publish_tm_albums' ),
				]
			) . ';'
		);

		wp_register_script( 'tm-chord-convert', TM_PLUGIN_URL . 'assets/js/chord-convert.js', [], TM_VERSION, true );

		$deps = [
			'tm-editor-shared',
			'tm-chord-convert',
			'wp-api-fetch',
			'wp-blocks',
			'wp-element',
			'wp-block-editor',
			'wp-components',
			'wp-data',
			'wp-core-data',
			'wp-i18n',
			'wp-server-side-render',
		];

		foreach ( [ 'track-card', 'album-card', 'tour-card', 'catalog', 'playlist', 'playlist-editor' ] as $block ) {
			$handle = 'tm-block-' . $block . '-editor';

			wp_register_script( $handle, TM_PLUGIN_URL . 'blocks/' . $block . '/index.js', $deps, TM_VERSION, true );
			wp_set_script_translations( $handle, 'track-manager', TM_PLUGIN_DIR . 'languages' );

			register_block_type(
				TM_PLUGIN_DIR . 'blocks/' . $block,
				[ 'editor_script_handles' => [ $handle ] ]
			);
		}
	}
}

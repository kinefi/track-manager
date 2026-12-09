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
		$deps = [
			'wp-blocks',
			'wp-element',
			'wp-block-editor',
			'wp-components',
			'wp-data',
			'wp-core-data',
			'wp-server-side-render',
		];

		$blocks = [ 'track-card', 'album-card', 'tour-card' ];
		foreach ( $blocks as $block ) {
			$dir    = TM_PLUGIN_DIR . 'blocks/' . $block;
			$handle = 'tm-block-' . $block . '-editor';

			if ( file_exists( $dir . '/index.js' ) ) {
				wp_register_script(
					$handle,
					TM_PLUGIN_URL . 'blocks/' . $block . '/index.js',
					$deps,
					TM_VERSION,
					true
				);
			}

			if ( file_exists( $dir . '/block.json' ) ) {
				register_block_type(
					$dir,
					[
						'editor_script_handles' => [ $handle ],
					]
				);
			}
		}
	}
}

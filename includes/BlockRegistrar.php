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
		$blocks = [ 'track-card', 'album-card', 'tour-card' ];
		foreach ( $blocks as $block ) {
			$dir = TM_PLUGIN_DIR . 'blocks/' . $block;
			if ( file_exists( $dir . '/block.json' ) ) {
				register_block_type( $dir );
			}
		}
	}
}

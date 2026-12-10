<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps a single <h1> on song, album and tour pages.
 *
 * "auto": block themes lose their Post Title block (the hero is the h1); classic themes keep their own h1 and
 * the hero becomes an h2. "h1": for templates that print no title at all.
 */
final readonly class ThemeTitle {
	public function register(): void {
		add_filter( 'render_block_core/post-title', [ $this, 'hide_post_title' ], 10, 3 );
	}

	public static function hero_tag( int $post_id ): string {
		if ( ! is_singular() || get_queried_object_id() !== $post_id ) {
			return 'h2'; // Embedded in another page, which has its own h1.
		}
		return 'h1' === AdminMenu::get_settings()['hero_heading'] || wp_is_block_theme() ? 'h1' : 'h2';
	}

	public function hide_post_title( string $content, array $block, ?object $instance = null ): string {
		if ( ! is_singular( [ 'tm_track', 'tm_album', 'tm_tour' ] ) ) {
			return $content;
		}
		$id = get_queried_object_id();
		// Leave titles inside query loops alone, and posts whose content has no card to replace the title.
		if ( (int) ( $instance->context['postId'] ?? 0 ) !== $id || ! self::has_card( $id ) ) {
			return $content;
		}
		return '';
	}

	private static function has_card( int $id ): bool {
		foreach ( [ 'track-card', 'album-card', 'tour-card' ] as $card ) {
			if ( has_block( 'track-manager/' . $card, $id ) ) {
				return true;
			}
		}
		return false;
	}
}

<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Songs and play counts for the playlist block. The counter is public and therefore approximate.
 */
final class Playlist {
	public const COUNT_META = '_tm_play_count';
	public const SONGS_META = '_tm_playlist_songs';
	public const SORTS      = [ 'default', 'alpha', 'oldest', 'newest', 'popular' ];
	private const WAIT      = 600;

	public function register(): void {
		add_action( 'rest_api_init', [ $this, 'register_route' ] );
		add_filter( 'manage_tm_playlist_posts_columns', [ $this, 'columns' ] );
		add_action( 'manage_tm_playlist_posts_custom_column', [ $this, 'column' ], 10, 2 );
	}

	public function columns( array $columns ): array {
		$date = $columns['date'] ?? null;
		unset( $columns['date'] );
		$columns['tm_songs'] = __( 'Şarkı sayısı', 'track-manager' );
		return null === $date ? $columns : $columns + [ 'date' => $date ];
	}

	public function column( string $column, int $post_id ): void {
		if ( 'tm_songs' === $column ) {
			echo esc_html( (string) count( self::saved_ids( $post_id ) ) );
		}
	}

	/** Song IDs of a saved playlist, in the chosen order. */
	private static function saved_ids( int $playlist ): array {
		return array_values( array_filter( array_map( 'absint', (array) get_post_meta( $playlist, self::SONGS_META, true ) ) ) );
	}

	public function register_route(): void {
		register_rest_route(
			'track-manager/v1',
			'/play',
			[
				'methods'             => 'POST',
				// Visitors are not logged in, and a nonce would expire on cached pages.
				'permission_callback' => '__return_true',
				'callback'            => [ $this, 'count_play' ],
				'args'                => [
					'id' => [
						'required'          => true,
						'sanitize_callback' => 'absint',
					],
				],
			]
		);
	}

	public function count_play( object $request ): array|\WP_Error {
		$id = absint( $request->get_param( 'id' ) );
		if ( 'tm_track' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || post_password_required( $id ) ) {
			return new \WP_Error( 'tm_no_song', 'Unknown song.', [ 'status' => 404 ] );
		}

		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key   = 'tm_play_' . md5( wp_salt() . $ip . '|' . $id );
		$counted = ! get_transient( $key );
		if ( $counted ) {
			set_transient( $key, 1, self::WAIT );
			update_post_meta( $id, self::COUNT_META, (string) ( 1 + (int) get_post_meta( $id, self::COUNT_META, true ) ) );
		}
		// The count itself is not public.
		return [ 'counted' => $counted ];
	}

	/**
	 * What else the song page offers, with the icons the site already uses. Hidden or empty sections are left out.
	 *
	 * @return array<int, array{icon: string, label: string, anchor: string}>
	 */
	public static function extras( int $id ): array {
		$hidden  = Sanitizer::sections( get_post_meta( $id, '_tm_hidden_sections', true ) );
		$offers  = Catalog::available( $id );
		$labels  = Catalog::materials();
		$extras  = [];
		$add     = static function ( string $icon, string $label, string $anchor ) use ( &$extras ): void {
			// One box per icon, so two videos in the drawers do not show twice.
			$extras[ $icon ] ??= [ 'icon' => $icon, 'label' => $label, 'anchor' => $anchor ];
		};

		if ( ! in_array( 'videos', $hidden, true ) && [] !== TemplateHelper::prepare_videos( get_post_meta( $id, '_tm_videos', true ) ) ) {
			$add( '🎬', __( 'Video', 'track-manager' ), 'tm-videos' );
		}
		foreach ( [ 'book' => 'tm-book', 'chord' => 'tm-lyrics', 'game' => 'tm-game' ] as $key => $anchor ) {
			if ( in_array( $key, $offers, true ) ) {
				$add( $labels[ $key ][0], $labels[ $key ][1], $anchor );
			}
		}
		if ( ! in_array( 'materials', $hidden, true ) ) {
			foreach ( Sanitizer::materials( (array) get_post_meta( $id, '_tm_materials', true ) ) as $material ) {
				$url = 'youtube' === $material['type'] ? TemplateHelper::extract_youtube_id( $material['url'] ) : $material['url'];
				if ( '' !== $url ) {
					$add( $material['icon'] ?: '📄', $material['title'], 'tm-materials' );
				}
			}
		}
		return array_values( $extras );
	}

	/** Published songs that have an MP3, optionally limited to one album, tag or saved playlist, in the given order. */
	public static function songs( string $source, int $album, string $tag, string $sort, int $playlist = 0 ): array {
		$saved = [];
		if ( 'saved' === $source && 'tm_playlist' === get_post_type( $playlist ) && 'publish' === get_post_status( $playlist ) ) {
			$saved = array_flip( self::saved_ids( $playlist ) );
		}

		$songs = [];
		foreach ( Catalog::songs( 'alpha' ) as $song ) {
			if ( '' === $song['audio']
				|| ( 'saved' === $source && ! isset( $saved[ $song['id'] ] ) )
				|| ( 'album' === $source && ! in_array( $album, $song['albums'], true ) )
				|| ( 'tag' === $source && ! in_array( $tag, array_column( $song['tags'], 'slug' ), true ) ) ) {
				continue;
			}
			// A saved playlist has its own order.
			$song['order'] = $saved[ $song['id'] ] ?? $song['order'];
			$song['plays'] = (int) get_post_meta( $song['id'], self::COUNT_META, true );
			$song['extras'] = self::extras( $song['id'] );
			$songs[]       = $song;
		}

		// "Order" number first; songs with the same number stay alphabetical.
		usort( $songs, static fn( array $a, array $b ): int => $a['order'] <=> $b['order'] );
		foreach ( $songs as $position => &$song ) {
			$song['position'] = $position;
		}
		unset( $song );

		// Same rules as compare() in playlist.js.
		usort(
			$songs,
			static fn( array $a, array $b ): int => ( match ( $sort ) {
				'alpha'   => strcmp( Catalog::turkish_key( $a['title'] ), Catalog::turkish_key( $b['title'] ) ),
				'oldest'  => ( $a['year'] ?: PHP_INT_MAX ) <=> ( $b['year'] ?: PHP_INT_MAX ),
				'newest'  => $b['year'] <=> $a['year'],
				'popular' => $b['plays'] <=> $a['plays'],
				default   => 0,
			} ) ?: $a['position'] <=> $b['position']
		);
		return $songs;
	}
}

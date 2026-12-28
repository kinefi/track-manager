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
	public const SORTS      = [ 'default', 'alpha', 'oldest', 'newest', 'popular' ];
	private const WAIT      = 600;

	public function register(): void {
		add_action( 'rest_api_init', [ $this, 'register_route' ] );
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

		$plays = (int) get_post_meta( $id, self::COUNT_META, true );
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key   = 'tm_play_' . md5( wp_salt() . $ip . '|' . $id );
		if ( ! get_transient( $key ) ) {
			set_transient( $key, 1, self::WAIT );
			update_post_meta( $id, self::COUNT_META, (string) ++$plays );
		}
		return [ 'plays' => $plays ];
	}

	/** Published songs that have an MP3, optionally limited to one album or tag, in the given order. */
	public static function songs( string $source, int $album, string $tag, string $sort ): array {
		$songs = [];
		foreach ( Catalog::songs( 'alpha' ) as $song ) {
			if ( '' === $song['audio']
				|| ( 'album' === $source && ! in_array( $album, $song['albums'], true ) )
				|| ( 'tag' === $source && ! in_array( $tag, array_column( $song['tags'], 'slug' ), true ) ) ) {
				continue;
			}
			$song['plays'] = (int) get_post_meta( $song['id'], self::COUNT_META, true );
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

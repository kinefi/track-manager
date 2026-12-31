<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data for the song catalogue block. Filtering and searching happen in the browser (assets/js/catalog.js).
 */
final readonly class Catalog {
	public const TAG_ARG = 'tm_etiket';

	private const ALPHABET = 'abcçdefgğhıijklmnoöpqrsştuüvwxyz';

	/** Material key => [ icon, label ]. */
	public static function materials(): array {
		return [
			'mp3'   => [ '🎵', __( 'MP3', 'track-manager' ) ],
			'chord' => [ '🎸', __( 'Akor', 'track-manager' ) ],
			'book'  => [ '📖', __( 'Kitap', 'track-manager' ) ],
			'sheet' => [ '🎹', __( 'Nota', 'track-manager' ) ],
			'game'  => [ '🎮', __( 'Oyun', 'track-manager' ) ],
		];
	}

	/** Which materials a song offers. Sections hidden on the song page do not count. */
	public static function available( int $id ): array {
		$meta   = static fn( string $key ): string => trim( (string) get_post_meta( $id, $key, true ) );
		$hidden = Sanitizer::sections( get_post_meta( $id, '_tm_hidden_sections', true ) );
		$shows  = static fn( string $section ): bool => ! in_array( $section, $hidden, true );
		$sheets = array_filter(
			Sanitizer::materials( (array) get_post_meta( $id, '_tm_materials', true ) ),
			static fn( array $m ): bool => '' !== $m['url']
				&& ( 'image' === $m['type'] || in_array( $m['preset'] ?? '', [ 'piano', 'melodica' ], true ) )
		);

		return array_keys(
			array_filter(
				[
					'mp3'   => '' !== $meta( '_tm_audio_url' ),
					'chord' => $shows( 'lyrics' ) && 1 === preg_match( '/\[[^\]]+\]/', $meta( '_tm_lyrics_chords' ) ),
					'book'  => $shows( 'book' ) && ( '' !== $meta( '_tm_book_embed' ) || '' !== $meta( '_tm_book_pdf' )
						|| '' !== TemplateHelper::extract_youtube_id( $meta( '_tm_book_video' ) ) ),
					'sheet' => $shows( 'materials' ) && [] !== $sheets,
					'game'  => $shows( 'game' ) && '' !== $meta( '_tm_game_embed' ),
				]
			)
		);
	}

	/** All published songs, sorted. Password protected songs are left out so their lyrics stay private. */
	public static function songs( string $sort ): array {
		$songs = [];
		$years = [];

		$posts = get_posts(
			[
				'post_type'    => 'tm_track',
				'post_status'  => 'publish',
				'has_password' => false,
				'numberposts'  => -1,
			]
		);

		foreach ( $posts as $post ) {
			$id   = (int) $post->ID;
			$year = 0;
			foreach ( array_filter( array_map( 'absint', (array) get_post_meta( $id, '_tm_album_ids', true ) ) ) as $album ) {
				$years[ $album ] ??= 'publish' === get_post_status( $album )
					&& preg_match( '/\d{4}/', (string) get_post_meta( $album, '_tm_release_year', true ), $m ) ? (int) $m[0] : 0;
				// A song on several albums came out with the oldest one.
				if ( $years[ $album ] && ( ! $year || $years[ $album ] < $year ) ) {
					$year = $years[ $album ];
				}
			}

			// A year typed on the song itself wins over the albums.
			if ( preg_match( '/\d{4}/', (string) get_post_meta( $id, '_tm_year', true ), $own ) ) {
				$year = (int) $own[0];
			}

			$lyrics = (string) get_post_meta( $id, '_tm_plain_lyrics', true )
				?: ChordParser::to_plain_lyrics( (string) get_post_meta( $id, '_tm_lyrics_chords', true ) );
			if ( in_array( 'lyrics', Sanitizer::sections( get_post_meta( $id, '_tm_hidden_sections', true ) ), true ) ) {
				$lyrics = '';
			}
			$tags = get_the_terms( $id, 'tm_tag' );

			$songs[] = [
				'id'        => $id,
				'title'     => wp_specialchars_decode( get_the_title( $id ), ENT_QUOTES ),
				'url'       => (string) get_permalink( $id ),
				'cover'     => (string) get_the_post_thumbnail_url( $id, 'medium_large' ),
				'color'     => sanitize_hex_color( (string) get_post_meta( $id, '_tm_hero_bg', true ) )
					?: AdminMenu::get_settings()['default_hero_bg'],
				'year'      => $year,
				'tags'      => is_array( $tags ) ? $tags : [],
				'lyrics'    => $lyrics,
				'materials' => self::available( $id ),
				'audio'     => trim( (string) get_post_meta( $id, '_tm_audio_url', true ) ),
				'order'     => (int) ( $post->menu_order ?? 0 ),
				'albums'    => array_values( array_filter( array_map( 'absint', (array) get_post_meta( $id, '_tm_album_ids', true ) ) ) ),
			];
		}

		return self::sort( $songs, $sort );
	}

	/** "oldest": by album release year, songs without a year last. Otherwise alphabetical. */
	public static function sort( array $songs, string $sort ): array {
		usort(
			$songs,
			static function ( array $a, array $b ) use ( $sort ): int {
				$by_year = 'oldest' === $sort ? ( $a['year'] ?: PHP_INT_MAX ) <=> ( $b['year'] ?: PHP_INT_MAX ) : 0;
				return $by_year ?: strcmp( self::turkish_key( $a['title'] ), self::turkish_key( $b['title'] ) );
			}
		);
		return $songs;
	}

	/** A byte-comparable key in Turkish alphabetical order, without needing the intl extension. */
	public static function turkish_key( string $text ): string {
		static $map = null;
		if ( null === $map ) {
			$map = [];
			foreach ( mb_str_split( self::ALPHABET ) as $i => $letter ) {
				$map[ $letter ] = chr( 65 + $i );
			}
			$map += [
				'â' => $map['a'],
				'î' => $map['i'],
				'û' => $map['u'],
			];
		}
		return strtr( mb_strtolower( strtr( $text, [ 'I' => 'ı', 'İ' => 'i' ] ) ), $map );
	}

	/**
	 * Link for a topic tag: the catalogue page filtered by it, if "all songs URL" points to a page with the
	 * catalogue block; otherwise the normal tag archive.
	 */
	public static function tag_url( object $tag ): string {
		$url  = (string) AdminMenu::get_settings()['default_tracks_all_url'];
		$page = '' !== $url ? url_to_postid( $url ) : 0;

		if ( $page && has_block( 'track-manager/catalog', $page ) ) {
			return add_query_arg( self::TAG_ARG, rawurlencode( $tag->slug ), $url );
		}
		return (string) get_term_link( $tag );
	}
}

<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalises structured post meta. Used when saving and again when rendering, so rows stored by older
 * versions can never raise "undefined array key" warnings.
 */
final class Sanitizer {
	public const MATERIAL_TYPES   = [ 'pdf', 'image', 'youtube', 'audio', 'canva' ];
	public const MATERIAL_PRESETS = [ 'activities', 'rhythm', 'piano', 'melodica', 'karaoke' ];
	public const STREAMING_KEYS   = [ 'spotify', 'youtube', 'apple_music', 'deezer' ];

	private static function rows( mixed $value ): array {
		return is_array( $value ) ? array_values( array_filter( $value, 'is_array' ) ) : [];
	}

	private static function text( mixed $value ): string {
		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	}

	private static function url( mixed $value ): string {
		return is_scalar( $value ) ? esc_url_raw( trim( (string) $value ) ) : '';
	}

	public static function videos( mixed $value ): array {
		return array_map(
			static fn( array $v ): array => [
				'label'      => self::text( $v['label'] ?? '' ),
				'youtube_id' => self::text( $v['youtube_id'] ?? '' ),
			],
			self::rows( $value )
		);
	}

	public static function materials( mixed $value ): array {
		return array_map(
			static function ( array $m ): array {
				$type   = in_array( $m['type'] ?? '', self::MATERIAL_TYPES, true ) ? $m['type'] : 'pdf';
				$preset = in_array( $m['preset'] ?? '', self::MATERIAL_PRESETS, true ) ? $m['preset'] : '';

				return [
					'preset'        => $preset,
					'icon'          => self::text( $m['icon'] ?? '' ),
					'title'         => self::text( $m['title'] ?? '' ),
					'type'          => $type,
					'desc'          => self::text( $m['desc'] ?? '' ),
					// A YouTube row may hold a bare video ID, which esc_url_raw() would turn into "http://ID".
					'url'           => 'youtube' === $type ? self::text( $m['url'] ?? '' ) : self::url( $m['url'] ?? '' ),
					'download_url'  => self::url( $m['download_url'] ?? '' ),
					'btn_label'     => self::text( $m['btn_label'] ?? '' ),
					'archive_url'   => self::url( $m['archive_url'] ?? '' ),
					'archive_label' => self::text( $m['archive_label'] ?? '' ),
				];
			},
			self::rows( $value )
		);
	}

	public static function tour_stops( mixed $value ): array {
		return array_map(
			static fn( array $s ): array => [
				'date'       => self::text( $s['date'] ?? '' ),
				'city'       => self::text( $s['city'] ?? '' ),
				'venue'      => self::text( $s['venue'] ?? '' ),
				'ticket_url' => self::url( $s['ticket_url'] ?? '' ),
			],
			self::rows( $value )
		);
	}

	public static function streaming( mixed $value ): array {
		$out = [];
		foreach ( self::STREAMING_KEYS as $key ) {
			$url = is_array( $value ) ? self::url( $value[ $key ] ?? '' ) : '';
			if ( '' !== $url ) {
				$out[ $key ] = $url;
			}
		}
		return $out;
	}

	public const SECTIONS = [ 'lyrics', 'videos', 'book', 'materials', 'game', 'share' ];

	public static function sections( mixed $value ): array {
		return is_array( $value ) ? array_values( array_intersect( self::SECTIONS, $value ) ) : [];
	}

	/** Frame height in pixels, or '' for automatic. */
	public static function height( mixed $value ): string {
		$px = is_scalar( $value ) ? absint( $value ) : 0;
		return $px > 0 ? (string) max( 300, min( 2000, $px ) ) : '';
	}

	/** Design width in pixels the game is laid out at, or '' for the default. */
	public static function width( mixed $value ): string {
		$px = is_scalar( $value ) ? absint( $value ) : 0;
		return $px > 0 ? (string) max( 300, min( 3000, $px ) ) : '';
	}

	public static function ids( mixed $value ): array {
		return is_array( $value ) ? array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) ) : [];
	}
}

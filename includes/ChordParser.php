<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final readonly class ChordParser {
	/**
	 * Renders ChordPro-like text. Chords may stand before a word, inside it or on their own.
	 * The result contains no newlines between elements, so it adds no blank lines in any white-space mode.
	 */
	public static function to_chord_html( string $raw ): string {
		$lines  = preg_split( '/\r\n|\r|\n/', trim( $raw ) ) ?: [];
		$output = '';

		foreach ( $lines as $line ) {
			// A "word" is a run of non-space characters; a [chord] counts as one unit even if it contains spaces.
			preg_match_all( '/(?:\[[^\]]*\]|\[|[^\s\[])+/u', $line, $words );

			if ( [] === $words[0] ) {
				$output .= '<br>';
				continue;
			}

			$output .= '<div>' . implode( ' ', array_map( self::render_word( ... ), $words[0] ) ) . '</div>';
		}

		return $output;
	}

	private static function render_word( string $word ): string {
		$parts  = preg_split( '/(\[[^\]]*\])/u', $word, -1, PREG_SPLIT_DELIM_CAPTURE ) ?: [ $word ];
		$groups = [];
		$chord  = null;

		foreach ( $parts as $index => $part ) {
			if ( 1 === $index % 2 ) { // Captured chord.
				if ( null !== $chord ) {
					$groups[] = self::render_group( $chord, '' );
				}
				$chord = trim( substr( $part, 1, -1 ) );
				continue;
			}
			if ( '' !== $part ) {
				$groups[] = self::render_group( $chord ?? '', $part );
				$chord    = null;
			}
		}
		if ( null !== $chord ) {
			$groups[] = self::render_group( $chord, '' );
		}

		$html = implode( '', $groups );
		return count( $groups ) > 1 ? '<span class="ac-joined">' . $html . '</span>' : $html;
	}

	private static function render_group( string $chord, string $text ): string {
		$html = '' !== $chord ? '<span class="ac-chord">' . esc_html( $chord ) . '</span>' : '';
		if ( '' !== $text ) {
			$html .= '<span class="ac-word">' . esc_html( $text ) . '</span>';
		}
		return '<span class="ac-group">' . $html . '</span>';
	}

	public static function to_plain_lyrics( string $raw ): string {
		$lines = preg_split( '/\r\n|\r|\n/', $raw ) ?: [];
		$plain = [];

		foreach ( $lines as $line ) {
			$clean = preg_replace( '/\[[^\]]*\]/u', '', $line ) ?? $line;
			// Drop lines that held only chords; keep real blank lines between verses.
			if ( '' === trim( $clean ) && '' !== trim( $line ) ) {
				continue;
			}
			$plain[] = trim( preg_replace( '/[ \t]{2,}/', ' ', $clean ) ?? $clean );
		}

		return trim( implode( "\n", $plain ) );
	}
}

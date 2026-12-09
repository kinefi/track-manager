<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final readonly class ChordParser {
	public static function to_chord_html( string $raw ): string {
		$lines  = preg_split( '/\r\n|\r|\n/', trim( $raw ) ) ?: [];
		$output = [];

		foreach ( $lines as $line ) {
			$trimmed = trim( $line );
			if ( '' === $trimmed ) {
				$output[] = '<br>';
				continue;
			}

			$tokens     = preg_split( '/\s+/', $trimmed ) ?: [];
			$line_parts = [];

			foreach ( $tokens as $token ) {
				if ( preg_match( '/^\[([^\]]+)\](.*)$/u', $token, $matches ) ) {
					$chord = esc_html( $matches[1] );
					$word  = esc_html( $matches[2] );

					$line_parts[] = sprintf(
						'<span class="ac-group"><span class="ac-chord">%s</span><span class="ac-word">%s</span></span>',
						$chord,
						$word
					);
				} else {
					$line_parts[] = sprintf(
						'<span class="ac-group"><span class="ac-word">%s</span></span>',
						esc_html( $token )
					);
				}
			}

			$output[] = '<div>' . implode( ' ', $line_parts ) . '</div>';
		}

		return implode( "\n", $output );
	}

	public static function to_plain_lyrics( string $raw ): string {
		$cleaned = preg_replace( '/\[([^\]]+)\]/u', '', $raw ) ?? $raw;
		return trim( $cleaned );
	}
}

<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final readonly class TemplateHelper {
	public static function get_wrapper_style_attr(): string {
		$s = AdminMenu::get_settings();
		return sprintf(
			'--sb-accent: %s; --sb-mod-cream: %s; --sb-mod-peach: %s;',
			esc_attr( $s['accent_color'] ),
			esc_attr( $s['surface_cream'] ),
			esc_attr( $s['surface_peach'] )
		);
	}

	public static function render_share_bar( string $title ): string {
		ob_start();
		?>
		<div class="sb-top-share-bar sb-no-print" data-share-title="<?php echo esc_attr( $title ); ?>">
			<div class="sb-share-row">
				<span class="sb-share-label"><?php esc_html_e( 'arkadaşlarınla paylaş', 'track-manager' ); ?></span>
				<div class="sb-share-icons" aria-label="<?php esc_attr_e( 'Sosyal medyada paylaş', 'track-manager' ); ?>">
					<button type="button" class="sb-share-icon-btn wp" data-platform="whatsapp" title="WhatsApp" aria-label="WhatsApp">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.141 5.266-1.375c1.453.797 3.094 1.219 4.766 1.219 5.516 0 9.969-4.453 9.969-9.969s-4.453-10.016-9.969-10.016zm5.813 14.125c-.25.703-1.438 1.344-1.984 1.422-.531.078-1.203.109-1.938-.125-.453-.141-1.016-.328-1.75-.641-3.078-1.328-5.078-4.453-5.234-4.656-.156-.203-1.25-1.656-1.25-3.156s.781-2.234 1.063-2.547c.281-.313.609-.391.813-.391.203 0 .406 0 .594.016.188.016.438-.078.688.516.25.609.859 2.094.938 2.25.078.156.125.344.031.547-.094.203-.141.328-.281.5-.141.172-.297.391-.422.516-.141.141-.281.297-.125.578.156.281.703 1.156 1.5 1.875 1.031.922 1.906 1.203 2.188 1.344.281.141.453.109.625-.078.172-.188.719-.844.906-1.125.188-.281.391-.234.656-.141.266.094 1.672.797 1.953.938.281.141.469.203.547.328.078.125.078.719-.172 1.422z"></path></svg>
					</button>
					<button type="button" class="sb-share-icon-btn tg" data-platform="telegram" title="Telegram" aria-label="Telegram">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.9 4.3 18.7 19.4c-.2 1-.9 1.3-1.8.8l-4.9-3.6-2.4 2.3c-.3.3-.5.5-1 .5l.4-5 9.1-8.2c.4-.4-.1-.6-.6-.2L6.2 13.1 1.4 11.6c-1-.3-1.1-1 .2-1.5l18.9-7.3c.9-.3 1.6.2 1.4 1.5z"></path></svg>
					</button>
					<button type="button" class="sb-share-icon-btn sg" data-platform="signal" title="Signal" aria-label="Signal">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C6.5 2 2 6.1 2 11.2c0 1.8.6 3.5 1.6 4.9L2.5 21l5.1-1.3c1.3.6 2.8.9 4.4.9 5.5 0 10-4.2 10-9.4S17.5 2 12 2zm0 16.6c-1.4 0-2.8-.4-3.9-1l-.4-.2-2.6.7.6-2.5-.3-.4c-.9-1.2-1.4-2.6-1.4-4 0-4 3.6-7.2 8-7.2s8 3.2 8 7.2-3.6 7.400-8 7.400z"></path></svg>
					</button>
					<button type="button" class="sb-share-icon-btn ln" data-platform="copy" title="<?php esc_attr_e( 'Linki kopyala', 'track-manager' ); ?>" aria-label="<?php esc_attr_e( 'Linki kopyala', 'track-manager' ); ?>">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.6 13.4a1 1 0 0 1 0-1.4l3-3a1 1 0 1 1 1.4 1.4l-3 3a1 1 0 0 1-1.4 0zM8.5 19.9a4.5 4.5 0 0 1-4.4-7.6l2.8-2.8a1 1 0 0 1 1.4 1.4l-2.8 2.8a2.5 2.5 0 0 0 3.5 3.5l2.8-2.8a1 1 0 0 1 1.4 1.4l-2.8 2.8a4.5 4.5 0 0 1-2 1.3zm7.2-5.4a1 1 0 0 1 0-1.4l2.8-2.8a2.5 2.5 0 0 0-3.5-3.5l-2.8 2.8a1 1 0 0 1-1.4-1.4l2.8-2.8a4.5 4.5 0 0 1 6.3 6.3l-2.8 2.8a1 1 0 0 1-1.4 0z"></path></svg>
					</button>
				</div>
			</div>
			<div class="sb-share-toast"></div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public static function render_videos_section( array $videos, string $title ): string {
		if ( empty( $videos ) ) {
			return '';
		}
		$first_id = $videos[0]['youtube_id'] ?? '';
		if ( '' === $first_id ) {
			return '';
		}
		ob_start();
		?>
		<section id="tm-videos" class="sb-card sb-card-white sb-no-print">
			<h2 class="sb-section-title sb-serif">
				<span><?php esc_html_e( 'Videolar', 'track-manager' ); ?></span>
				<?php if ( count( $videos ) > 1 ) : ?>
					<div class="sb-video-tabs">
						<?php foreach ( $videos as $i => $vid ) : ?>
							<button type="button" class="sb-tab-btn <?php echo 0 === $i ? 'active' : ''; ?>" data-video-id="<?php echo esc_attr( $vid['youtube_id'] ); ?>">
								<?php echo esc_html( $vid['label'] ?: __( 'Video', 'track-manager' ) ); ?>
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</h2>
			<div class="sb-video-wrap">
				<iframe class="sb-yt-frame" src="<?php echo esc_url( 'https://www.youtube.com/embed/' . $first_id ); ?>" title="<?php echo esc_attr( $title ); ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	public static function render_feedback_section( int $post_id ): string {
		ob_start();
		?>
		<section class="sb-card sb-no-print">
			<h2 class="sb-section-title sb-serif"><?php esc_html_e( 'Görüşlerinizi Bize İletin', 'track-manager' ); ?></h2>
			<form class="tm-feedback-form" data-post-id="<?php echo esc_attr( (string) $post_id ); ?>">
				<div class="tm-hp" aria-hidden="true"><input type="text" name="<?php echo esc_attr( FeedbackHandler::HONEYPOT ); ?>" tabindex="-1" autocomplete="off"></div>
				<div class="sb-form-grid">
					<div class="sb-field">
						<label><?php esc_html_e( 'Adınız Soyadınız', 'track-manager' ); ?></label>
						<input type="text" name="name" maxlength="100" class="sb-input" required placeholder="<?php esc_attr_e( 'Adınız', 'track-manager' ); ?>">
					</div>
					<div class="sb-field">
						<label><?php esc_html_e( 'E-posta Adresiniz', 'track-manager' ); ?></label>
						<input type="email" name="email" class="sb-input" required placeholder="ornek@mail.com">
					</div>
				</div>
				<div class="sb-field">
					<label><?php esc_html_e( 'Görüş ve Önerileriniz', 'track-manager' ); ?></label>
					<textarea name="message" maxlength="5000" class="sb-textarea" required placeholder="<?php esc_attr_e( 'Düşünceleriniz...', 'track-manager' ); ?>"></textarea>
				</div>
				<button type="submit" class="sb-btn sb-btn-primary"><?php esc_html_e( 'Gönder', 'track-manager' ); ?></button>
				<div class="sb-form-status"></div>
			</form>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	public static function render_streaming_buttons( array $streaming ): string {
		if ( empty( $streaming ) ) {
			return '';
		}
		$labels = [
			'spotify'     => 'Spotify',
			'youtube'     => 'YouTube Music',
			'apple_music' => 'Apple Music',
			'deezer'      => 'Deezer',
		];
		ob_start();
		?>
		<div class="sb-btn-group" style="justify-content:center;">
			<?php foreach ( $streaming as $key => $url ) : ?>
				<?php if ( ! empty( $url ) && isset( $labels[ $key ] ) ) : ?>
					<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer" class="sb-btn">
						<?php echo esc_html( $labels[ $key ] ); ?>
					</a>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Returns the 11-character video ID for a bare ID or any usual YouTube URL, otherwise ''.
	 */
	public static function extract_youtube_id( string $input ): string {
		$input = trim( $input );
		$valid = static fn( mixed $id ): string => is_string( $id ) && 1 === preg_match( '/^[A-Za-z0-9_-]{11}$/', $id ) ? $id : '';

		if ( '' !== $valid( $input ) ) {
			return $input;
		}

		$parts = wp_parse_url( preg_match( '#^(https?:)?//#i', $input ) ? $input : 'https://' . $input );
		$host  = preg_replace( '/^(www|m|music)\./', '', strtolower( $parts['host'] ?? '' ) );
		$path  = $parts['path'] ?? '';

		if ( 'youtu.be' === $host ) {
			return $valid( explode( '/', ltrim( $path, '/' ) )[0] );
		}
		if ( 'youtube.com' !== $host && 'youtube-nocookie.com' !== $host ) {
			return '';
		}
		if ( preg_match( '#^/(?:embed|shorts|live|v)/([^/]+)#', $path, $matches ) ) {
			return $valid( $matches[1] );
		}

		parse_str( $parts['query'] ?? '', $query );
		return $valid( $query['v'] ?? '' );
	}

	/** Videos that have a usable ID, ready for the player. */
	public static function prepare_videos( mixed $raw ): array {
		$videos = [];
		foreach ( Sanitizer::videos( $raw ) as $video ) {
			$id = self::extract_youtube_id( $video['youtube_id'] );
			if ( '' !== $id ) {
				$videos[] = [ 'label' => $video['label'], 'youtube_id' => $id ];
			}
		}
		return $videos;
	}

	/** Song length: what was typed, otherwise what WordPress read from the MP3 in the media library. */
	public static function duration( int $post_id ): string {
		$typed = trim( (string) get_post_meta( $post_id, '_tm_duration', true ) );
		if ( '' !== $typed ) {
			return $typed;
		}
		$url        = (string) get_post_meta( $post_id, '_tm_audio_url', true );
		$attachment = '' === $url ? 0 : (int) attachment_url_to_postid( $url );
		$meta       = $attachment > 0 ? wp_get_attachment_metadata( $attachment ) : false;
		return is_array( $meta ) ? sanitize_text_field( (string) ( $meta['length_formatted'] ?? '' ) ) : '';
	}

	/** The Canva link a visitor can open: the embed address without its "embed" flag. */
	public static function canva_view_url( string $url ): string {
		$clean = preg_replace( '/([?&])embed(=[^&]*)?(&|$)/', '$1', $url );
		return rtrim( (string) $clean, '?&' );
	}

	/** Global archive link that belongs to a built-in material drawer. */
	public static function preset_archive_url( string $preset, array $settings ): string {
		$key = match ( $preset ) {
			'activities' => 'default_activities_url',
			'rhythm'     => 'default_rhythm_url',
			'piano'      => 'default_piano_url',
			'melodica'   => 'default_melodica_url',
			'karaoke'    => 'default_karaoke_url',
			default      => '',
		};
		return '' === $key ? '' : (string) ( $settings[ $key ] ?? '' );
	}

	/**
	 * Escaped description with each album name linked. Albums the text does not mention are listed below it.
	 *
	 * @param array<int, array{title: string, url: string}> $albums Linked albums.
	 */
	public static function subtitle_with_album_links( string $subtitle, array $albums ): string {
		$html   = esc_html( $subtitle );
		$links  = [];
		$unused = [];

		foreach ( $albums as $i => $album ) {
			$needle  = esc_html( $album['title'] );
			$pattern = '/' . preg_quote( $needle, '/' ) . '/iu';
			if ( '' !== $needle && 1 === preg_match( $pattern, $html, $found ) ) {
				$token           = "\x1A{$i}\x1A";
				$links[ $token ] = self::album_link( $album, $found[0] );
				$html            = (string) preg_replace( $pattern, $token, $html, 1 );
			} else {
				$unused[] = self::album_link( $album, $needle );
			}
		}

		$html = nl2br( strtr( $html, $links ) );
		if ( [] !== $unused ) {
			$html .= ( '' !== $html ? '<br>' : '' ) . esc_html__( 'Albüm:', 'track-manager' ) . ' ' . implode( ', ', $unused );
		}
		return $html;
	}

	private static function album_link( array $album, string $text ): string {
		return '<a class="sb-album-link" href="' . esc_url( $album['url'] ) . '">' . $text . '</a>';
	}
}

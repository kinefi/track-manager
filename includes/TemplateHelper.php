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
					<button type="button" class="sb-share-icon-btn ig" data-platform="instagram" title="Instagram" aria-label="Instagram">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"></path></svg>
					</button>
					<button type="button" class="sb-share-icon-btn fb" data-platform="facebook" title="Facebook" aria-label="Facebook">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22.675 0h-21.35c-.732 0-1.325.593-1.325 1.325v21.351c0 .731.593 1.324 1.325 1.324h11.495v-9.294h-3.128v-3.622h3.128v-2.671c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12v9.293h6.116c.73 0 1.323-.593 1.323-1.325v-21.35c0-.732-.593-1.325-1.325-1.325z"></path></svg>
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
		<section class="sb-card sb-card-white sb-no-print">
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
			'bandcamp'    => 'Bandcamp',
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
}

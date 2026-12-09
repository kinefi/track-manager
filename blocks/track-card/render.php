<?php
/**
 * Render callback for track-manager/track-card block.
 */

declare(strict_types=1);

use TrackManager\AdminMenu;
use TrackManager\ChordParser;
use TrackManager\TemplateHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = ! empty( $attributes['trackId'] ) ? absint( $attributes['trackId'] ) : get_the_ID();
if ( ! $post_id || 'tm_track' !== get_post_type( $post_id ) ) {
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		echo '<div style="padding:20px;border:1px dashed #ccc;text-align:center;">' . esc_html__( 'Şarkı Kartı Önizlemesi: Lütfen sağ panelden bir Şarkı ID seçin veya Şarkı bilgilerini doldurup kaydedin.', 'track-manager' ) . '</div>';
	}
	return;
}

wp_enqueue_style( 'tm-frontend' );
wp_enqueue_script( 'tm-frontend' );

$settings        = AdminMenu::get_settings();
$title           = get_the_title( $post_id );
$cover_url       = get_the_post_thumbnail_url( $post_id, 'large' );
$hero_bg         = (string) get_post_meta( $post_id, '_tm_hero_bg', true ) ?: $settings['default_hero_bg'];
$audio_url       = (string) get_post_meta( $post_id, '_tm_audio_url', true );
$subtitle        = (string) get_post_meta( $post_id, '_tm_subtitle', true );
$streaming       = (array) get_post_meta( $post_id, '_tm_streaming', true );
$lyrics_chords   = (string) get_post_meta( $post_id, '_tm_lyrics_chords', true );
$plain_lyrics    = (string) get_post_meta( $post_id, '_tm_plain_lyrics', true );
$raw_videos      = (array) get_post_meta( $post_id, '_tm_videos', true );
$videos          = array_values(
	array_filter(
		array_map(
			static function ( mixed $v ): ?array {
				if ( ! is_array( $v ) ) {
					return null;
				}
				$yt_id = TemplateHelper::extract_youtube_id( (string) ( $v['youtube_id'] ?? '' ) );
				if ( '' === $yt_id ) {
					return null;
				}
				return [
					'label'      => sanitize_text_field( (string) ( $v['label'] ?? '' ) ),
					'youtube_id' => $yt_id,
				];
			},
			$raw_videos
		)
	)
);
$book_title      = (string) get_post_meta( $post_id, '_tm_book_title', true ) ?: __( 'Hikaye kitabı', 'track-manager' );
$book_desc       = (string) get_post_meta( $post_id, '_tm_book_desc', true );
$book_embed      = (string) get_post_meta( $post_id, '_tm_book_embed', true );
$book_pdf        = (string) get_post_meta( $post_id, '_tm_book_pdf', true );
$book_buy        = (string) get_post_meta( $post_id, '_tm_book_buy', true );
$book_all        = (string) get_post_meta( $post_id, '_tm_book_all', true ) ?: ( $settings['default_books_all_url'] ?? '' );
$materials_title = (string) get_post_meta( $post_id, '_tm_materials_title', true ) ?: $settings['default_materials_title'];
$raw_materials   = (array) get_post_meta( $post_id, '_tm_materials', true );
$materials       = array_values(
	array_filter(
		$raw_materials,
		static fn( mixed $m ): bool => is_array( $m ) && '' !== trim( (string) ( $m['url'] ?? '' ) )
	)
);
$game_title      = (string) get_post_meta( $post_id, '_tm_game_title', true ) ?: __( 'Etkileşimli Oyun', 'track-manager' );
$game_embed      = (string) get_post_meta( $post_id, '_tm_game_embed', true );
$game_all        = (string) get_post_meta( $post_id, '_tm_game_all', true ) ?: ( $settings['default_games_all_url'] ?? '' );
$tags            = get_the_terms( $post_id, 'tm_tag' );
$album_ids       = array_filter( array_map( 'absint', (array) get_post_meta( $post_id, '_tm_album_ids', true ) ) );

if ( '' === $plain_lyrics && '' !== $lyrics_chords ) {
	$plain_lyrics = ChordParser::to_plain_lyrics( $lyrics_chords );
}
$has_chords    = '' !== trim( $lyrics_chords );
$has_lyrics    = '' !== trim( $plain_lyrics ) || $has_chords;
$archive_url   = ! empty( $settings['default_tracks_all_url'] ) ? $settings['default_tracks_all_url'] : get_post_type_archive_link( 'tm_track' );
$show_feedback = isset( $attributes['showFeedback'] ) ? (bool) $attributes['showFeedback'] : (bool) $settings['show_feedback_default'];
?>
<div class="sb-song-page" style="<?php echo TemplateHelper::get_wrapper_style_attr(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">

	<header class="sb-kite-hero" style="background-color: <?php echo esc_attr( $hero_bg ); ?>;">
		<h1 class="sb-kite-mega-title"><?php echo esc_html( $title ); ?></h1>
	</header>

	<div class="sb-top-grid <?php echo $has_lyrics ? '' : 'sb-single-col'; ?>">
		<div class="sb-cover-card">
			<?php if ( $cover_url ) : ?>
				<img class="sb-cover" src="<?php echo esc_url( $cover_url ); ?>" alt="<?php echo esc_attr( $title ); ?>">
			<?php endif; ?>

			<?php if ( '' !== $audio_url ) : ?>
				<div class="sb-audio-box">
					<audio controls preload="metadata">
						<source src="<?php echo esc_url( $audio_url ); ?>" type="audio/mpeg">
					</audio>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $album_ids ) || ( is_array( $tags ) && ! empty( $tags ) ) ) : ?>
				<div class="sb-tags">
					<?php foreach ( $album_ids as $alb_id ) : ?>
						<?php if ( get_post_status( $alb_id ) ) : ?>
							<a href="<?php echo esc_url( get_permalink( $alb_id ) ); ?>" class="sb-tag">💿 <?php echo esc_html( get_the_title( $alb_id ) ); ?></a>
						<?php endif; ?>
					<?php endforeach; ?>

					<?php if ( is_array( $tags ) ) : ?>
						<?php foreach ( $tags as $tag ) : ?>
							<a href="<?php echo esc_url( get_term_link( $tag ) ); ?>" class="sb-tag">#<?php echo esc_html( $tag->name ); ?></a>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $subtitle ) : ?>
				<p class="sb-subtitle"><?php echo wp_kses_post( nl2br( esc_html( $subtitle ) ) ); ?></p>
			<?php endif; ?>

			<?php echo TemplateHelper::render_streaming_buttons( $streaming ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>

		<?php if ( $has_lyrics ) : ?>
			<section class="sb-card" style="margin-bottom: 0;">
				<h2 class="sb-section-title sb-serif">
					<span><?php esc_html_e( 'Şarkı Sözleri', 'track-manager' ); ?></span>
					<div style="display: flex; gap: 6px; align-items: center;" class="sb-no-print">
						<?php if ( $has_chords ) : ?>
							<div class="sb-lyrics-tabs">
								<button type="button" class="sb-tab-btn active" data-pane="lyrics"><?php esc_html_e( 'Sözler', 'track-manager' ); ?></button>
								<button type="button" class="sb-tab-btn" data-pane="chords"><?php esc_html_e( 'Söz + Akor', 'track-manager' ); ?></button>
							</div>
						<?php endif; ?>
						<button type="button" class="sb-tab-btn tm-copy-lyrics"><?php esc_html_e( 'Kopyala', 'track-manager' ); ?></button>
					</div>
				</h2>

				<div class="sb-chord-pane active sb-lyrics-box" data-pane-name="lyrics"><?php echo esc_html( $plain_lyrics ); ?></div>

				<?php if ( $has_chords ) : ?>
					<div class="sb-chord-pane sb-lyrics-box" data-pane-name="chords" style="font-size: 14px;">
						<?php echo ChordParser::to_chord_html( $lyrics_chords ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>
	</div>

	<?php echo TemplateHelper::render_videos_section( $videos, $title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<?php if ( '' !== $book_embed || '' !== $book_pdf ) : ?>
		<section class="sb-card sb-card-peach">
			<h2 class="sb-section-title sb-serif"><?php echo esc_html( $book_title ); ?></h2>
			<?php if ( '' !== $book_desc ) : ?>
				<p style="font-size: 14px; color: var(--sb-text); opacity: 0.85; margin-bottom: 16px;"><?php echo esc_html( $book_desc ); ?></p>
			<?php endif; ?>

			<?php if ( '' !== $book_embed ) : ?>
				<div class="sb-canva-wrap">
					<iframe loading="lazy" src="<?php echo esc_url( $book_embed ); ?>" title="<?php echo esc_attr( $book_title ); ?>" allowfullscreen></iframe>
				</div>
			<?php endif; ?>

			<div class="sb-btn-group">
				<?php if ( '' !== $book_pdf ) : ?>
					<a href="<?php echo esc_url( $book_pdf ); ?>" target="_blank" rel="noopener noreferrer" class="sb-btn sb-btn-primary"><?php esc_html_e( 'İndir (PDF)', 'track-manager' ); ?></a>
				<?php endif; ?>
				<?php if ( '' !== $book_buy ) : ?>
					<a href="<?php echo esc_url( $book_buy ); ?>" target="_blank" rel="noopener noreferrer" class="sb-btn"><?php esc_html_e( 'Kitabı Satın Al / Edin', 'track-manager' ); ?></a>
				<?php endif; ?>
				<?php if ( '' !== $book_all ) : ?>
					<a href="<?php echo esc_url( $book_all ); ?>" target="_blank" rel="noopener noreferrer" class="sb-btn"><?php esc_html_e( 'Tüm Kitaplar', 'track-manager' ); ?></a>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $materials ) ) : ?>
		<section class="sb-card sb-materials-section">
			<h2 class="sb-section-title sb-serif"><?php echo esc_html( $materials_title ); ?></h2>

			<?php foreach ( $materials as $mat ) : ?>
				<?php
				$m_type  = $mat['type'] ?? 'pdf';
				$m_url   = $mat['url'] ?? '';
				$m_title = $mat['title'] ?? '';
				$m_icon  = $mat['icon'] ?? '📄';
				$m_desc  = $mat['desc'] ?? '';
				?>
				<div class="sb-accordion-item">
					<button type="button" class="sb-accordion-header" aria-expanded="false">
						<span class="sb-accordion-label">
							<span class="sb-accordion-icon"><?php echo esc_html( $m_icon ); ?></span>
							<span><?php echo esc_html( $m_title ); ?></span>
						</span>
						<span class="sb-accordion-arrow">▼</span>
					</button>
					<div class="sb-accordion-content">
						<?php if ( '' !== $m_desc ) : ?>
							<p class="sb-accordion-desc"><?php echo esc_html( $m_desc ); ?></p>
						<?php endif; ?>

						<?php if ( 'pdf' === $m_type && '' !== $m_url ) : ?>
							<div class="sb-pdf-viewer">
								<iframe src="<?php echo esc_url( $m_url ); ?>" title="<?php echo esc_attr( $m_title ); ?>"></iframe>
							</div>
						<?php elseif ( 'image' === $m_type && '' !== $m_url ) : ?>
							<div class="sb-a4-sheet">
								<img src="<?php echo esc_url( $m_url ); ?>" alt="<?php echo esc_attr( $m_title ); ?>">
							</div>
						<?php elseif ( 'youtube' === $m_type && '' !== $m_url ) : ?>
							<?php $yt_id = TemplateHelper::extract_youtube_id( $m_url ); ?>
							<div class="sb-rhythm-video-wrap">
								<iframe loading="lazy" src="<?php echo esc_url( 'https://www.youtube.com/embed/' . $yt_id ); ?>" title="<?php echo esc_attr( $m_title ); ?>" allowfullscreen></iframe>
							</div>
						<?php elseif ( 'audio' === $m_type && '' !== $m_url ) : ?>
							<div class="sb-audio-panel">
								<audio controls preload="metadata" style="width: 100%; display: block;">
									<source src="<?php echo esc_url( $m_url ); ?>" type="audio/mpeg">
								</audio>
							</div>
						<?php endif; ?>

						<div class="sb-btn-group">
							<?php if ( '' !== $m_url && 'youtube' !== $m_type ) : ?>
								<a href="<?php echo esc_url( $m_url ); ?>" target="_blank" rel="noopener noreferrer" class="sb-btn sb-btn-primary">
									<?php echo esc_html( $mat['btn_label'] ?: __( 'Aç / İndir', 'track-manager' ) ); ?>
								</a>
							<?php endif; ?>
							<?php if ( ! empty( $mat['archive_url'] ) ) : ?>
								<a href="<?php echo esc_url( $mat['archive_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="sb-btn">
									<?php echo esc_html( $mat['archive_label'] ?: __( 'Tümü', 'track-manager' ) ); ?>
								</a>
							<?php endif; ?>
							<?php if ( '' !== $m_url ) : ?>
								<?php
								$share_link = 'youtube' === $m_type
									? 'https://www.youtube.com/watch?v=' . TemplateHelper::extract_youtube_id( $m_url )
									: $m_url;
								?>
								<button type="button" class="sb-btn sb-btn-share" data-share-direct-title="<?php echo esc_attr( $m_title ); ?>" data-share-direct-url="<?php echo esc_url( $share_link ); ?>">
									<?php esc_html_e( 'Paylaş', 'track-manager' ); ?>
								</button>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>

	<?php if ( '' !== $game_embed ) : ?>
		<section class="sb-card sb-card-white sb-no-print">
			<h2 class="sb-section-title sb-serif"><?php echo esc_html( $game_title ); ?></h2>
			<div class="sb-game-wrap">
				<iframe loading="lazy" scrolling="no" src="<?php echo esc_url( $game_embed ); ?>" title="<?php echo esc_attr( $game_title ); ?>" allowfullscreen></iframe>
			</div>
			<?php if ( '' !== $game_all ) : ?>
				<div class="sb-btn-group">
					<a href="<?php echo esc_url( $game_all ); ?>" target="_blank" rel="noopener noreferrer" class="sb-btn sb-btn-primary"><?php esc_html_e( 'Tüm Oyunlar', 'track-manager' ); ?></a>
				</div>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php echo TemplateHelper::render_share_bar( $title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<?php if ( $show_feedback ) : ?>
		<?php echo TemplateHelper::render_feedback_section( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php endif; ?>

	<?php if ( $archive_url ) : ?>
		<div class="sb-footer-area sb-no-print">
			<a href="<?php echo esc_url( $archive_url ); ?>" class="sb-all-songs-link">
				<span>← <?php esc_html_e( 'Tüm Şarkılar', 'track-manager' ); ?></span>
			</a>
		</div>
	<?php endif; ?>

</div>

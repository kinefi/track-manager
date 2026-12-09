<?php
/**
 * Render callback for track-manager/album-card block.
 */

declare(strict_types=1);

use TrackManager\AdminMenu;
use TrackManager\TemplateHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = ! empty( $attributes['albumId'] ) ? absint( $attributes['albumId'] ) : get_the_ID();
if ( ! $post_id || 'tm_album' !== get_post_type( $post_id ) ) {
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		echo '<div style="padding:20px;border:1px dashed #ccc;text-align:center;">' . esc_html__( 'Albüm Kartı Önizlemesi: Lütfen sağ panelden bir Albüm ID seçin veya Albüm bilgilerini kaydedin.', 'track-manager' ) . '</div>';
	}
	return;
}

wp_enqueue_style( 'tm-frontend' );
wp_enqueue_script( 'tm-frontend' );

$settings     = AdminMenu::get_settings();
$title        = get_the_title( $post_id );
$cover_url    = get_the_post_thumbnail_url( $post_id, 'large' );
$hero_bg      = (string) get_post_meta( $post_id, '_tm_hero_bg', true ) ?: $settings['default_hero_bg'];
$release_year = (string) get_post_meta( $post_id, '_tm_release_year', true );
$record_label = (string) get_post_meta( $post_id, '_tm_record_label', true );
$subtitle     = (string) get_post_meta( $post_id, '_tm_subtitle', true );
$streaming    = (array) get_post_meta( $post_id, '_tm_streaming', true );
$raw_videos   = (array) get_post_meta( $post_id, '_tm_videos', true );
$book_title   = (string) get_post_meta( $post_id, '_tm_book_title', true ) ?: __( 'Albüm Kitapçığı', 'track-manager' );
$book_desc    = (string) get_post_meta( $post_id, '_tm_book_desc', true );
$book_embed   = (string) get_post_meta( $post_id, '_tm_book_embed', true );
$book_pdf     = (string) get_post_meta( $post_id, '_tm_book_pdf', true );

$videos = array_values(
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

$all_tracks = get_posts(
	[
		'post_type'   => 'tm_track',
		'numberposts' => -1,
		'orderby'     => [ 'menu_order' => 'ASC', 'title' => 'ASC' ],
	]
);

$album_tracks = array_values(
	array_filter(
		$all_tracks,
		static function ( \WP_Post $track ) use ( $post_id ): bool {
			$linked = array_map( 'intval', (array) get_post_meta( $track->ID, '_tm_album_ids', true ) );
			return in_array( $post_id, $linked, true );
		}
	)
);

$archive_url = get_post_type_archive_link( 'tm_album' );
?>
<div class="sb-song-page" style="<?php echo TemplateHelper::get_wrapper_style_attr(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">

	<header class="sb-kite-hero" style="background-color: <?php echo esc_attr( $hero_bg ); ?>;">
		<h1 class="sb-kite-mega-title"><?php echo esc_html( $title ); ?></h1>
	</header>

	<div class="sb-top-grid">
		<div class="sb-cover-card">
			<?php if ( $cover_url ) : ?>
				<img class="sb-cover" src="<?php echo esc_url( $cover_url ); ?>" alt="<?php echo esc_attr( $title ); ?>">
			<?php endif; ?>

			<?php if ( '' !== $release_year || '' !== $record_label ) : ?>
				<div class="sb-tags">
					<?php if ( '' !== $release_year ) : ?>
						<span class="sb-tag">📅 <?php echo esc_html( $release_year ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $record_label ) : ?>
						<span class="sb-tag">🏷️ <?php echo esc_html( $record_label ); ?></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $subtitle ) : ?>
				<p class="sb-subtitle"><?php echo wp_kses_post( nl2br( esc_html( $subtitle ) ) ); ?></p>
			<?php endif; ?>

			<?php echo TemplateHelper::render_streaming_buttons( $streaming ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>

		<section class="sb-card" style="margin-bottom: 0;">
			<h2 class="sb-section-title sb-serif">
				<span><?php esc_html_e( 'Albümdeki Şarkılar', 'track-manager' ); ?></span>
				<span class="sb-tag"><?php echo esc_html( count( $album_tracks ) . ' ' . __( 'Şarkı', 'track-manager' ) ); ?></span>
			</h2>

			<?php if ( empty( $album_tracks ) ) : ?>
				<p class="sb-subtitle"><?php esc_html_e( 'Bu albüme henüz şarkı bağlanmamış. Şarkı düzenleme sayfasından bu albümü seçtiğinizde şarkılar burada otomatik sıralanır.', 'track-manager' ); ?></p>
			<?php else : ?>
				<ol class="tm-tracklist">
					<?php foreach ( $album_tracks as $index => $track ) : ?>
						<?php
						$t_audio    = (string) get_post_meta( $track->ID, '_tm_audio_url', true );
						$t_duration = (string) get_post_meta( $track->ID, '_tm_duration', true );
						?>
						<li class="tm-tracklist-item">
							<div class="tm-tracklist-main">
								<span class="tm-track-num"><?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
								<a href="<?php echo esc_url( get_permalink( $track->ID ) ); ?>" class="tm-track-link">
									<?php echo esc_html( $track->post_title ); ?>
								</a>
								<?php if ( '' !== $t_duration ) : ?>
									<span class="tm-track-duration"><?php echo esc_html( $t_duration ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( '' !== $t_audio ) : ?>
								<div class="tm-tracklist-audio">
									<audio controls preload="none">
										<source src="<?php echo esc_url( $t_audio ); ?>" type="audio/mpeg">
									</audio>
								</div>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</section>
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
			<?php if ( '' !== $book_pdf ) : ?>
				<div class="sb-btn-group">
					<a href="<?php echo esc_url( $book_pdf ); ?>" target="_blank" rel="noopener noreferrer" class="sb-btn sb-btn-primary"><?php esc_html_e( 'İndir (PDF)', 'track-manager' ); ?></a>
				</div>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php echo TemplateHelper::render_share_bar( $title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<?php if ( $archive_url ) : ?>
		<div class="sb-footer-area sb-no-print">
			<a href="<?php echo esc_url( $archive_url ); ?>" class="sb-all-songs-link">
				<span>← <?php esc_html_e( 'Tüm Albümler', 'track-manager' ); ?></span>
			</a>
		</div>
	<?php endif; ?>

</div>

<?php
/**
 * Render callback for track-manager/tour-card block.
 */

declare(strict_types=1);

use TrackManager\AdminMenu;
use TrackManager\TemplateHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = ! empty( $attributes['tourId'] ) ? absint( $attributes['tourId'] ) : get_the_ID();
if ( ! $post_id || 'tm_tour' !== get_post_type( $post_id ) ) {
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		echo '<div style="padding:20px;border:1px dashed #ccc;text-align:center;">' . esc_html__( 'Turne Kartı Önizlemesi: Lütfen sağ panelden bir Turne ID seçin veya Turne bilgilerini kaydedin.', 'track-manager' ) . '</div>';
	}
	return;
}

wp_enqueue_style( 'tm-frontend' );
wp_enqueue_script( 'tm-frontend' );

$settings   = AdminMenu::get_settings();
$title      = get_the_title( $post_id );
$cover_url  = get_the_post_thumbnail_url( $post_id, 'large' );
$hero_bg    = (string) get_post_meta( $post_id, '_tm_hero_bg', true ) ?: $settings['default_hero_bg'];
$date_range = (string) get_post_meta( $post_id, '_tm_tour_dates_label', true );
$subtitle   = (string) get_post_meta( $post_id, '_tm_subtitle', true );
$stops      = (array) get_post_meta( $post_id, '_tm_tour_stops', true );
$raw_videos = (array) get_post_meta( $post_id, '_tm_videos', true );
$videos     = array_values(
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

$tour_tracks = array_values(
	array_filter(
		$all_tracks,
		static function ( \WP_Post $track ) use ( $post_id ): bool {
			$linked = array_map( 'intval', (array) get_post_meta( $track->ID, '_tm_tour_ids', true ) );
			return in_array( $post_id, $linked, true );
		}
	)
);

$archive_url = get_post_type_archive_link( 'tm_tour' );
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

			<?php if ( '' !== $date_range ) : ?>
				<div class="sb-tags">
					<span class="sb-tag">🗓️ <?php echo esc_html( $date_range ); ?></span>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $subtitle ) : ?>
				<p class="sb-subtitle"><?php echo wp_kses_post( nl2br( esc_html( $subtitle ) ) ); ?></p>
			<?php endif; ?>
		</div>

		<section class="sb-card" style="margin-bottom: 0;">
			<h2 class="sb-section-title sb-serif">
				<span><?php esc_html_e( 'Turne Durakları', 'track-manager' ); ?></span>
				<span class="sb-tag"><?php echo esc_html( count( $stops ) . ' ' . __( 'Konser', 'track-manager' ) ); ?></span>
			</h2>

			<?php if ( empty( $stops ) ) : ?>
				<p class="sb-subtitle"><?php esc_html_e( 'Yakında yeni turne tarihleri açıklanacak.', 'track-manager' ); ?></p>
			<?php else : ?>
				<div class="tm-tour-stops">
					<?php foreach ( $stops as $stop ) : ?>
						<div class="tm-tour-stop-row">
							<div class="tm-stop-info">
								<strong class="tm-stop-date"><?php echo esc_html( $stop['date'] ?? '' ); ?></strong>
								<span class="tm-stop-place">
									<?php echo esc_html( trim( ( $stop['city'] ?? '' ) . ' — ' . ( $stop['venue'] ?? '' ), ' —' ) ); ?>
								</span>
							</div>
							<?php if ( ! empty( $stop['ticket_url'] ) ) : ?>
								<a href="<?php echo esc_url( $stop['ticket_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="sb-btn sb-btn-primary">
									<?php esc_html_e( 'Bilet / Detay', 'track-manager' ); ?>
								</a>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>
	</div>

	<?php if ( ! empty( $tour_tracks ) ) : ?>
		<section class="sb-card sb-card-peach">
			<h2 class="sb-section-title sb-serif"><?php esc_html_e( 'Turne Repertuvarı', 'track-manager' ); ?></h2>
			<ol class="tm-tracklist">
				<?php foreach ( $tour_tracks as $index => $track ) : ?>
					<li class="tm-tracklist-item">
						<div class="tm-tracklist-main">
							<span class="tm-track-num"><?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
							<a href="<?php echo esc_url( get_permalink( $track->ID ) ); ?>" class="tm-track-link">
								<?php echo esc_html( $track->post_title ); ?>
							</a>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
	<?php endif; ?>

	<?php echo TemplateHelper::render_videos_section( $videos, $title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<?php echo TemplateHelper::render_share_bar( $title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<?php if ( $archive_url ) : ?>
		<div class="sb-footer-area sb-no-print">
			<a href="<?php echo esc_url( $archive_url ); ?>" class="sb-all-songs-link">
				<span>← <?php esc_html_e( 'Tüm Turneler', 'track-manager' ); ?></span>
			</a>
		</div>
	<?php endif; ?>

</div>

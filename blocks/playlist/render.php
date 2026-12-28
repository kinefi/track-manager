<?php
/**
 * Render callback for track-manager/playlist block.
 */

declare(strict_types=1);

use TrackManager\AdminMenu;
use TrackManager\Playlist;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$sort   = in_array( $attributes['sort'] ?? '', Playlist::SORTS, true ) ? $attributes['sort'] : 'default';
$songs  = Playlist::songs( (string) ( $attributes['source'] ?? 'all' ), (int) ( $attributes['albumId'] ?? 0 ), (string) ( $attributes['tag'] ?? '' ), $sort, (int) ( $attributes['playlistId'] ?? 0 ) );
$thumbs = $attributes['showThumbs'] ?? true;
$first  = $songs[0] ?? null;

wp_enqueue_style( 'tm-frontend' );
wp_enqueue_script( 'tm-playlist' );
?>
<div class="tm-playlist" style="<?php echo esc_attr( '--sb-accent: ' . AdminMenu::get_settings()['accent_color'] . ';' ); ?>"
	data-endpoint="<?php echo esc_url( rest_url( 'track-manager/v1/play' ) ); ?>"
	data-autoplay="<?php echo ( $attributes['autoplayNext'] ?? true ) ? '1' : '0'; ?>"
	data-playing="<?php esc_attr_e( '● Şimdi Çalıyor', 'track-manager' ); ?>"
	data-paused="<?php esc_attr_e( 'Duraklatıldı', 'track-manager' ); ?>">
	<?php if ( null === $first ) : ?>
		<p class="tm-pl-empty"><?php esc_html_e( 'Bu listede henüz çalınacak şarkı yok.', 'track-manager' ); ?></p>
	<?php else : ?>
		<?php if ( $attributes['showSearch'] ?? true ) : ?>
			<input type="search" class="tm-pl-search" placeholder="<?php esc_attr_e( 'Şarkı adı veya sözlerinde ara…', 'track-manager' ); ?>" aria-label="<?php esc_attr_e( 'Şarkı adı veya sözlerinde ara…', 'track-manager' ); ?>">
		<?php endif; ?>

		<div class="tm-pl-hero">
			<span class="tm-pl-cover">
				<span aria-hidden="true">♪</span>
				<img src="<?php echo esc_url( $first['cover'] ); ?>" alt=""<?php echo '' === $first['cover'] ? ' hidden' : ''; ?>>
			</span>
			<div class="tm-pl-info">
				<div class="tm-pl-meta">
					<span class="tm-pl-year"<?php echo $first['year'] ? '' : ' hidden'; ?>><?php echo $first['year'] ? esc_html( (string) $first['year'] ) : ''; ?></span>
					<span class="tm-pl-status"><?php esc_html_e( 'Seçili Parça', 'track-manager' ); ?></span>
				</div>
				<div class="tm-pl-title"><?php echo esc_html( $first['title'] ); ?></div>
				<a class="tm-pl-page" href="<?php echo esc_url( $first['url'] ); ?>" target="_blank" rel="noopener">📖 <?php esc_html_e( 'Ansiklopedi Sayfası', 'track-manager' ); ?></a>
			</div>
			<audio controls preload="metadata" src="<?php echo esc_url( $first['audio'] ); ?>"></audio>
		</div>

		<div class="tm-pl-toolbar">
			<span class="tm-pl-count" aria-live="polite"
				data-all="<?php esc_attr_e( 'Şarkı Listesi', 'track-manager' ); ?>"
				data-found="<?php esc_attr_e( 'Arama Sonuçları', 'track-manager' ); ?>"><?php echo esc_html( __( 'Şarkı Listesi', 'track-manager' ) . ' (' . count( $songs ) . ')' ); ?></span>
			<?php if ( $attributes['showSort'] ?? true ) : ?>
				<select class="tm-pl-sort" aria-label="<?php esc_attr_e( 'Sıralama', 'track-manager' ); ?>">
					<?php
					$options = [
						'default' => __( 'Varsayılan sıra', 'track-manager' ),
						'alpha'   => __( 'Alfabetik', 'track-manager' ),
						'oldest'  => __( 'Eskiden yeniye', 'track-manager' ),
						'newest'  => __( 'Yeniden eskiye', 'track-manager' ),
						'popular' => __( 'En çok dinlenenler', 'track-manager' ),
					];
					foreach ( $options as $value => $label ) :
						?>
						<option value="<?php echo esc_attr( $value ); ?>"<?php echo $value === $sort ? ' selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
		</div>

		<ol class="tm-pl-list" data-sort="<?php echo esc_attr( $sort ); ?>">
			<?php foreach ( $songs as $i => $song ) : ?>
				<li>
					<button type="button" class="tm-pl-item<?php echo 0 === $i ? ' is-active' : ''; ?>"
						data-id="<?php echo esc_attr( (string) $song['id'] ); ?>"
						data-title="<?php echo esc_attr( $song['title'] ); ?>"
						data-year="<?php echo esc_attr( (string) $song['year'] ); ?>"
						data-plays="<?php echo esc_attr( (string) $song['plays'] ); ?>"
						data-position="<?php echo esc_attr( (string) $song['position'] ); ?>"
						data-audio="<?php echo esc_url( $song['audio'] ); ?>"
						data-cover="<?php echo esc_url( $song['cover'] ); ?>"
						data-url="<?php echo esc_url( $song['url'] ); ?>"
						data-search="<?php echo esc_attr( implode( ' ', [ $song['title'], ...array_column( $song['tags'], 'name' ), $song['lyrics'] ] ) ); ?>">
						<span class="tm-pl-num"><?php echo esc_html( (string) ( $i + 1 ) ); ?></span>
						<?php if ( $thumbs ) : ?>
							<span class="tm-pl-thumb">
								<?php if ( '' !== $song['cover'] ) : ?>
									<img src="<?php echo esc_url( $song['cover'] ); ?>" alt="" loading="lazy">
								<?php else : ?>
									<span aria-hidden="true">♪</span>
								<?php endif; ?>
							</span>
						<?php endif; ?>
						<span class="tm-pl-name"><?php echo esc_html( $song['title'] ); ?></span>
						<span class="tm-pl-plays"<?php echo 'popular' === $sort ? '' : ' hidden'; ?>><span><?php echo esc_html( (string) $song['plays'] ); ?></span> <?php esc_html_e( 'dinlenme', 'track-manager' ); ?></span>
					</button>
				</li>
			<?php endforeach; ?>
		</ol>

		<p class="tm-pl-empty" role="status" hidden><?php esc_html_e( 'Aramanıza uyan şarkı bulunamadı.', 'track-manager' ); ?></p>
	<?php endif; ?>
</div>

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
$lists  = ! empty( $attributes['visitorLists'] );
$numbers = $attributes['showNumbers'] ?? true;
// Only administrators see play counts. Visitors get a rank, enough to sort by popularity.
$admin = current_user_can( 'manage_options' );
if ( ! $admin ) {
	$counts = array_values( array_unique( array_column( $songs, 'plays' ) ) );
	sort( $counts );
	$ranks = array_flip( $counts );
	foreach ( $songs as &$song ) {
		$song['plays'] = $ranks[ $song['plays'] ];
	}
	unset( $song );
	$first = $songs[0] ?? null;
}

// Empty colours keep the built-in dark design.
$accent = AdminMenu::get_settings()['accent_color'];
$style  = '';
foreach ( [ '--tm-pl-bg' => 'listBackground', '--tm-pl-panel' => 'panelColor', '--tm-pl-text' => 'listText', '--sb-accent' => 'accentColor', '--tm-pl-row' => 'rowColor', '--tm-pl-border' => 'borderColor', '--tm-pl-on-accent' => 'buttonText' ] as $property => $key ) {
	$color = (string) ( $attributes[ $key ] ?? '' );
	$color = preg_match( '/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color ) ? $color : ( '--sb-accent' === $property ? $accent : '' );
	$style .= '' === $color ? '' : $property . ': ' . $color . '; ';
}

// 0 means no limit.
$width  = min( 2000, max( 0, (int) ( $attributes['maxWidth'] ?? 640 ) ) );
$height = min( 3000, max( 0, (int) ( $attributes['listHeight'] ?? 440 ) ) );
$button = min( 120, max( 40, (int) ( $attributes['buttonSize'] ?? 72 ) ) );
$style .= '--tm-pl-width: ' . ( $width ? max( 280, $width ) . 'px' : 'none' ) . '; ';
$style .= '--tm-pl-list-height: ' . ( $height ? max( 150, $height ) . 'px' : 'none' ) . '; ';
$style .= '--tm-pl-button: ' . $button . 'px;';

wp_enqueue_style( 'tm-frontend' );
wp_enqueue_script( 'tm-playlist' );
?>
<div class="tm-playlist" style="<?php echo esc_attr( trim( $style ) ); ?>"
	data-endpoint="<?php echo esc_url( rest_url( 'track-manager/v1/play' ) ); ?>"
	data-autoplay="<?php echo ( $attributes['autoplayNext'] ?? true ) ? '1' : '0'; ?>"
	data-playing="<?php esc_attr_e( '● Şimdi Çalıyor', 'track-manager' ); ?>"
	data-selected="<?php esc_attr_e( 'Seçili Parça', 'track-manager' ); ?>"
	data-paused="<?php esc_attr_e( 'Duraklatıldı', 'track-manager' ); ?>"
	data-lists="<?php echo $lists ? '1' : '0'; ?>"
	data-share-text="<?php esc_attr_e( 'Şarkı listem', 'track-manager' ); ?>"
	data-copied="<?php esc_attr_e( 'Bağlantı kopyalandı!', 'track-manager' ); ?>"
	data-signal="<?php esc_attr_e( "Bağlantı kopyalandı, Signal'de yapıştırabilirsiniz.", 'track-manager' ); ?>"
	data-copy="<?php esc_attr_e( 'Bağlantıyı kopyalayın:', 'track-manager' ); ?>"
	data-saved="<?php esc_attr_e( 'Liste kaydedildi.', 'track-manager' ); ?>"
	data-replace="<?php esc_attr_e( 'Kayıtlı listeniz bu listeyle değiştirilsin mi?', 'track-manager' ); ?>"
	data-clear="<?php esc_attr_e( 'Listenizdeki tüm şarkılar çıkarılsın mı?', 'track-manager' ); ?>"
	data-gone="<?php esc_attr_e( 'Bu bağlantıdaki şarkılar bu listede yok.', 'track-manager' ); ?>"
	data-mine-empty="<?php esc_attr_e( 'Listeniz boş. Şarkıların yanındaki + ile ekleyin.', 'track-manager' ); ?>"
	data-no-match="<?php esc_attr_e( 'Aramanıza uyan şarkı bulunamadı.', 'track-manager' ); ?>">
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
					<?php if ( $attributes['showYear'] ?? true ) : ?>
						<span class="tm-pl-year"<?php echo $first['year'] ? '' : ' hidden'; ?>><?php echo $first['year'] ? esc_html( (string) $first['year'] ) : ''; ?></span>
					<?php endif; ?>
					<span class="tm-pl-status"<?php echo ( $attributes['showStatus'] ?? true ) ? '' : ' hidden'; ?>><?php esc_html_e( 'Seçili Parça', 'track-manager' ); ?></span>
				</div>
				<div class="tm-pl-title"><?php echo esc_html( $first['title'] ); ?></div>
				<div class="tm-pl-links">
					<?php if ( $attributes['showPageLink'] ?? true ) : ?>
						<a class="tm-pl-page" href="<?php echo esc_url( $first['url'] ); ?>" target="_blank" rel="noopener">📖 <?php esc_html_e( 'Ansiklopedi Sayfası', 'track-manager' ); ?></a>
					<?php endif; ?>
					<?php if ( $attributes['showExtras'] ?? true ) : ?>
						<span class="tm-pl-extras">
							<?php foreach ( $first['extras'] as $extra ) : ?>
								<a href="<?php echo esc_url( $first['url'] . '#' . $extra['anchor'] ); ?>" target="_blank" rel="noopener" title="<?php echo esc_attr( $extra['label'] ); ?>" aria-label="<?php echo esc_attr( $extra['label'] ); ?>"><?php echo esc_html( $extra['icon'] ); ?></a>
							<?php endforeach; ?>
						</span>
					<?php endif; ?>
				</div>
			</div>
			<audio controls preload="metadata" src="<?php echo esc_url( $first['audio'] ); ?>"></audio>
			<div class="tm-pl-controls" hidden>
				<button type="button" class="tm-pl-play" data-play="<?php esc_attr_e( 'Çal', 'track-manager' ); ?>" data-pause="<?php esc_attr_e( 'Duraklat', 'track-manager' ); ?>" aria-label="<?php esc_attr_e( 'Çal', 'track-manager' ); ?>">
					<svg class="tm-pl-icon-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
					<svg class="tm-pl-icon-pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>
				</button>
				<button type="button" class="tm-pl-stop" aria-label="<?php esc_attr_e( 'Durdur', 'track-manager' ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6h12v12H6z"/></svg>
				</button>
				<input type="range" class="tm-pl-seek" min="0" max="1000" value="0" aria-label="<?php esc_attr_e( 'Şarkıda ilerle', 'track-manager' ); ?>">
				<span class="tm-pl-time">0:00</span>
				<button type="button" class="tm-pl-mute" aria-pressed="false" aria-label="<?php esc_attr_e( 'Sesi kapat', 'track-manager' ); ?>">🔊</button>
			</div>
		</div>

		<?php if ( $lists ) : ?>
			<div class="tm-pl-tabs" role="group" aria-label="<?php esc_attr_e( 'Listeler', 'track-manager' ); ?>">
				<button type="button" data-view="all" aria-pressed="true"><?php esc_html_e( 'Tüm şarkılar', 'track-manager' ); ?></button>
				<button type="button" data-view="mine" aria-pressed="false"><?php esc_html_e( 'Listem', 'track-manager' ); ?> (<span class="tm-pl-mine">0</span>)</button>
				<button type="button" data-view="link" aria-pressed="false" hidden><?php esc_html_e( 'Bağlantıdaki liste', 'track-manager' ); ?></button>
			</div>
			<div class="tm-pl-actions" hidden>
				<button type="button" class="tm-pl-share" aria-expanded="false"><?php esc_html_e( 'Paylaş', 'track-manager' ); ?></button>
				<button type="button" class="tm-pl-save" hidden><?php esc_html_e( 'Listeme kaydet', 'track-manager' ); ?></button>
				<button type="button" class="tm-pl-clear" hidden><?php esc_html_e( 'Listeyi temizle', 'track-manager' ); ?></button>
				<span class="tm-pl-note" role="status"></span>
				<div class="tm-pl-share-menu" hidden>
					<?php
					foreach ( [ 'whatsapp' => 'WhatsApp', 'telegram' => 'Telegram', 'x' => 'X', 'facebook' => 'Facebook', 'bluesky' => 'Bluesky', 'email' => __( 'E-posta', 'track-manager' ) ] as $network => $label ) :
						?>
						<a data-network="<?php echo esc_attr( $network ); ?>" href="#" target="_blank" rel="noopener"><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
					<button type="button" data-network="signal">Signal</button>
					<button type="button" data-network="copy"><?php esc_html_e( 'Bağlantıyı kopyala', 'track-manager' ); ?></button>
					<button type="button" data-network="other" hidden><?php esc_html_e( 'Diğer…', 'track-manager' ); ?></button>
				</div>
				<p class="tm-pl-hint"><?php esc_html_e( 'Yer imine eklediğiniz bağlantı listenin şimdiki halini saklar.', 'track-manager' ); ?></p>
			</div>
		<?php endif; ?>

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
						data-extras="<?php echo esc_attr( (string) wp_json_encode( $song['extras'] ) ); ?>"
						data-search="<?php echo esc_attr( implode( ' ', [ $song['title'], ...array_column( $song['tags'], 'name' ), $song['lyrics'] ] ) ); ?>">
						<?php if ( $numbers ) : ?>
							<span class="tm-pl-num"><?php echo esc_html( (string) ( $i + 1 ) ); ?></span>
						<?php endif; ?>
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
						<?php if ( $admin ) : ?>
							<span class="tm-pl-plays"<?php echo 'popular' === $sort ? '' : ' hidden'; ?>><span><?php echo esc_html( (string) $song['plays'] ); ?></span> <?php esc_html_e( 'dinlenme', 'track-manager' ); ?></span>
						<?php endif; ?>
					</button>
					<?php if ( $lists ) : ?>
						<span class="tm-pl-tools">
							<button type="button" data-tool="up" aria-label="<?php echo esc_attr( __( 'Yukarı taşı', 'track-manager' ) . ': ' . $song['title'] ); ?>" hidden>↑</button>
							<button type="button" data-tool="down" aria-label="<?php echo esc_attr( __( 'Aşağı taşı', 'track-manager' ) . ': ' . $song['title'] ); ?>" hidden>↓</button>
							<button type="button" data-tool="toggle" aria-pressed="false" aria-label="<?php echo esc_attr( __( 'Listemde', 'track-manager' ) . ': ' . $song['title'] ); ?>">+</button>
						</span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>

		<p class="tm-pl-empty" role="status" hidden><?php esc_html_e( 'Aramanıza uyan şarkı bulunamadı.', 'track-manager' ); ?></p>
	<?php endif; ?>
</div>

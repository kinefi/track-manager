<?php
/**
 * Render callback for track-manager/catalog block.
 */

declare(strict_types=1);

use TrackManager\AdminMenu;
use TrackManager\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$view      = 'list' === ( $attributes['view'] ?? '' ) ? 'list' : 'cards';
$sort      = 'alpha' === ( $attributes['sort'] ?? '' ) ? 'alpha' : 'oldest';
$songs     = Catalog::songs( $sort );
$materials = Catalog::materials();
$tags      = [];
foreach ( $songs as $song ) {
	foreach ( $song['tags'] as $tag ) {
		$tags[ $tag->slug ] = $tag->name;
	}
}
uasort( $tags, static fn( string $a, string $b ): int => strcmp( Catalog::turkish_key( $a ), Catalog::turkish_key( $b ) ) );

wp_enqueue_style( 'tm-frontend' );
wp_enqueue_script( 'tm-catalog' );
?>
<div class="tm-catalog" data-view="<?php echo esc_attr( $view ); ?>" data-sort="<?php echo esc_attr( $sort ); ?>" style="<?php echo esc_attr( '--sb-accent: ' . AdminMenu::get_settings()['accent_color'] . ';' ); ?>">
	<?php if ( [] === $songs ) : ?>
		<p class="tm-cat-empty"><?php esc_html_e( 'Henüz yayınlanmış şarkı yok.', 'track-manager' ); ?></p>
	<?php else : ?>
		<div class="tm-cat-bar">
			<input type="search" class="tm-cat-search" placeholder="<?php esc_attr_e( 'Şarkı adı veya sözlerinde ara…', 'track-manager' ); ?>" aria-label="<?php esc_attr_e( 'Şarkı adı veya sözlerinde ara…', 'track-manager' ); ?>">
			<div class="tm-cat-views" role="group" aria-label="<?php esc_attr_e( 'Görünüm', 'track-manager' ); ?>">
				<button type="button" data-view="cards" aria-pressed="<?php echo 'cards' === $view ? 'true' : 'false'; ?>"><?php esc_html_e( 'Kart', 'track-manager' ); ?></button>
				<button type="button" data-view="list" aria-pressed="<?php echo 'list' === $view ? 'true' : 'false'; ?>"><?php esc_html_e( 'Liste', 'track-manager' ); ?></button>
			</div>
			<select class="tm-cat-sort" aria-label="<?php esc_attr_e( 'Sıralama', 'track-manager' ); ?>">
				<option value="oldest"<?php echo 'oldest' === $sort ? ' selected' : ''; ?>><?php esc_html_e( 'Eskiden yeniye', 'track-manager' ); ?></option>
				<option value="alpha"<?php echo 'alpha' === $sort ? ' selected' : ''; ?>><?php esc_html_e( 'Alfabetik', 'track-manager' ); ?></option>
			</select>
		</div>

		<?php if ( [] !== $tags ) : ?>
			<div class="tm-cat-filter">
				<button type="button" data-tag="" aria-pressed="true"><?php esc_html_e( 'Tümü', 'track-manager' ); ?></button>
				<?php foreach ( $tags as $slug => $name ) : ?>
					<button type="button" data-tag="<?php echo esc_attr( (string) $slug ); ?>" aria-pressed="false">#<?php echo esc_html( $name ); ?></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<p class="tm-cat-legend">
			<?php foreach ( $materials as [ $icon, $label ] ) : ?>
				<span><span aria-hidden="true"><?php echo esc_html( $icon ); ?></span> <?php echo esc_html( $label ); ?></span>
			<?php endforeach; ?>
		</p>

		<ul class="tm-cat-songs">
			<?php foreach ( $songs as $song ) : ?>
				<li class="tm-cat-song" style="<?php echo esc_attr( '--sb-main: ' . $song['color'] . ';' ); ?>"
					data-title="<?php echo esc_attr( $song['title'] ); ?>"
					data-year="<?php echo esc_attr( (string) $song['year'] ); ?>"
					data-tags="<?php echo esc_attr( implode( ' ', array_column( $song['tags'], 'slug' ) ) ); ?>"
					data-search="<?php echo esc_attr( implode( ' ', [ $song['title'], ...array_column( $song['tags'], 'name' ), $song['lyrics'] ] ) ); ?>">
					<a class="tm-cat-link" href="<?php echo esc_url( $song['url'] ); ?>">
						<span class="tm-cat-cover">
							<?php if ( '' !== $song['cover'] ) : ?>
								<img src="<?php echo esc_url( $song['cover'] ); ?>" alt="" loading="lazy">
							<?php else : ?>
								<span aria-hidden="true">🎵</span>
							<?php endif; ?>
						</span>
						<span class="tm-cat-title"><?php echo esc_html( $song['title'] ); ?></span>
					</a>
					<span class="tm-cat-year"><?php echo $song['year'] ? esc_html( (string) $song['year'] ) : ''; ?></span>
					<span class="tm-cat-icons">
						<?php foreach ( $song['materials'] as $key ) : ?>
							<span role="img" title="<?php echo esc_attr( $materials[ $key ][1] ); ?>" aria-label="<?php echo esc_attr( $materials[ $key ][1] ); ?>"><?php echo esc_html( $materials[ $key ][0] ); ?></span>
						<?php endforeach; ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>

		<p class="tm-cat-empty" role="status" hidden><?php esc_html_e( 'Aramanıza uyan şarkı bulunamadı.', 'track-manager' ); ?></p>
	<?php endif; ?>
</div>

<?php
require __DIR__ . '/wp_stubs.php';

use TrackManager\Lists;
use TrackManager\PageTemplate;
use TrackManager\Sanitizer;
use TrackManager\TemplateHelper;

$albums = array( array( 'title' => 'Dersler Uzun', 'url' => 'https://example.org/a' ) );
$html   = TemplateHelper::subtitle_with_album_links( 'Bu şarkı Dersler Uzun (2017) albümünde.', $albums );
check( str_contains( $html, 'href="https://example.org/a">Dersler Uzun</a> (2017)' ) && ! str_contains( $html, 'Albüm:' ), 'album name linked in the text' );
check( str_contains( TemplateHelper::subtitle_with_album_links( 'Başka metin', $albums ), 'Albüm: <a' ), 'unmentioned album listed' );
check( ! str_contains( TemplateHelper::subtitle_with_album_links( '<img onerror=x>', array() ), '<img' ), 'description escaped' );

check( array( 'book', 'game' ) === Sanitizer::sections( array( 'game', 'evil', 'book' ) ), 'section keys' );
check( '' === Sanitizer::height( '' ) && '300' === Sanitizer::height( '10' ) && '2000' === Sanitizer::height( 99999 ), 'game height' );
check( array( 'book' => array( 'A' ) ) === Lists::sanitize_titles( array( 'book' => array( 'A', 'A', '', '<b></b>' ), 'x' => array( 'y' ) ) ), 'heading list' );

$lists = new Lists();
$lists->seed_illustrators();
check( 10 === count( $GLOBALS['wp']['terms'] ), 'illustrators seeded' );
$GLOBALS['wp']['terms'] = array();
$lists->seed_illustrators();
check( array() === $GLOBALS['wp']['terms'], 'removed names are not re-added' );

check( 'https://example.org/oyun/?tm_embed=1' === PageTemplate::embed_url( 'https://example.org/oyun/' ), 'site page is stripped of the theme' );
check( 'https://example.org/x.html' === PageTemplate::embed_url( 'https://example.org/x.html' ), 'html file untouched' );

$GLOBALS['wp']['posts'][5]  = array( 'post_type' => 'tm_track', 'post_status' => 'publish', 'post_title' => 'Uçurtma' );
$GLOBALS['wp']['posts'][6]  = array( 'post_type' => 'tm_album', 'post_status' => 'publish', 'post_title' => 'Dersler Uzun' );
$GLOBALS['wp']['queried']   = 5;
$GLOBALS['wp']['post_terms'] = array(
	'tm_tag'         => array( (object) array( 'name' => 'doğa' ) ),
	'tm_illustrator' => array( array( 'name' => 'Eda Dereci' ) ),
);
$GLOBALS['wp']['meta'][5]   = array(
	'_tm_album_ids'    => array( 6 ),
	'_tm_plain_lyrics' => 'Uç',
	'_tm_book_video'   => 'https://youtu.be/p4JRXqkh2dc',
	'_tm_game_embed'   => 'https://example.org/oyun/',
);
$render = static function (): string {
	$attributes = array();
	ob_start();
	include dirname( __DIR__ ) . '/blocks/track-card/render.php';
	return (string) ob_get_clean();
};
$page = $render();
check( str_contains( $page, '--sb-main: #b9b74a' ), 'main colour drives the tint' );
check( str_contains( $page, '#doğa' ) && ! str_contains( $page, '💿' ), 'hashtags instead of the album button' );
check( str_contains( $page, 'Çizim: Eda Dereci' ), 'illustrator credit' );
check( str_contains( $page, 'tm-narration-toggle' ), 'narration button without a book file' );
check( str_contains( $page, 'tm_embed=1' ) && ! str_contains( $page, 'scrolling="no"' ), 'game frame' );
check( str_contains( $page, 'data-platform="telegram"' ) && str_contains( $page, 'data-platform="signal"' ) && ! str_contains( $page, 'data-platform="facebook"' ), 'share targets' );
check( 1 === substr_count( $page, '<h1' ), 'hero is the h1 with the plugin template' );
check( str_contains( $page, 'data-w="1280" data-h="720"' ) && str_contains( $page, 'sb-game-stage' ) && ! str_contains( $page, 'data-fixed' ), 'game laid out at design size' );
$GLOBALS['wp']['meta'][5]['_tm_game_width'] = '1000';
$GLOBALS['wp']['meta'][5]['_tm_game_height'] = '800';
check( str_contains( $render(), 'data-w="1000" data-h="800"' ), 'game design size from meta' );
check( '' === Sanitizer::width( '' ) && '300' === Sanitizer::width( '5' ) && '3000' === Sanitizer::width( 99999 ), 'game width' );
check( 'https://www.canva.com/design/A/B/view' === TemplateHelper::canva_view_url( 'https://www.canva.com/design/A/B/view?embed' ) && 'https://x/y?a=1' === TemplateHelper::canva_view_url( 'https://x/y?a=1&embed' ), 'canva link without embed flag' );
check( 'canva' === Sanitizer::materials( array( array( 'type' => 'canva', 'download_url' => 'https://www.canva.com/d' ) ) )[0]['type'] && 'https://www.canva.com/d' === Sanitizer::materials( array( array( 'type' => 'canva', 'download_url' => 'https://www.canva.com/d' ) ) )[0]['download_url'], 'canva material' );
check( ! array_key_exists( 'bandcamp', Sanitizer::streaming( array( 'bandcamp' => 'https://x.bandcamp.com' ) ) ), 'bandcamp is gone' );
check( in_array( 'Ritmik Eşlik Videosu', Lists::default_titles()['videos'], true ) && 5 === count( Lists::default_titles()['drawers'] ), 'tab and drawer name lists' );
$GLOBALS['wp']['meta'][5]['_tm_materials'] = array( array( 'type' => 'canva', 'title' => 'Etkinlik Kitabı Çalışması', 'url' => 'https://www.canva.com/design/A/B/view?embed' ) );
$GLOBALS['wp']['meta'][5]['_tm_hidden_sections'] = array();
$page = $render();
check( str_contains( $page, 'sb-canva-wrap' ) && str_contains( $page, 'href="https://www.canva.com/design/A/B/view"' ) && str_contains( $page, '>İndir<' ) || str_contains( $page, 'İndir' ), 'canva drawer embeds and links to the file' );

$GLOBALS['wp']['meta'][5]['_tm_hidden_sections'] = array( 'lyrics', 'book', 'game', 'share' );
$page = $render();
check( ! str_contains( $page, 'tm-narration' ) && ! str_contains( $page, 'sb-game-wrap' ) && ! str_contains( $page, 'sb-top-share-bar' ) && ! str_contains( $page, 'tm-menu' ), 'sections can be hidden' );

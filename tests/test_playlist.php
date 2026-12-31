<?php
require __DIR__ . '/wp_stubs.php';

use TrackManager\Playlist;

$song = static fn( $title, $order = 0 ) => array( 'post_type' => 'tm_track', 'post_status' => 'publish', 'post_title' => $title, 'menu_order' => $order );
$GLOBALS['wp']['posts'] = array(
	1 => $song( 'Zil', 1 ),
	2 => $song( 'Çay', 2 ),
	3 => $song( 'Sessiz' ),
	4 => array( 'post_status' => 'draft' ) + $song( 'Taslak' ),
	10 => array( 'post_type' => 'tm_album', 'post_status' => 'publish', 'post_title' => 'A' ),
);
$GLOBALS['wp']['meta'] = array(
	1  => array( '_tm_audio_url' => 'https://example.org/1.mp3' ),
	2  => array( '_tm_audio_url' => 'https://example.org/2.mp3', '_tm_album_ids' => array( 10 ), '_tm_play_count' => '3' ),
	4  => array( '_tm_audio_url' => 'https://example.org/4.mp3' ),
	10 => array( '_tm_release_year' => '2017' ),
);
$titles = static fn( ...$args ) => implode( ' ', array_column( Playlist::songs( ...$args ), 'title' ) );

check( 'Zil Çay' === $titles( 'all', 0, '', 'default' ), 'only songs with an MP3, by order number' );
check( 'Çay Zil' === $titles( 'all', 0, '', 'alpha' ) && 'Çay Zil' === $titles( 'all', 0, '', 'oldest' ) && 'Çay Zil' === $titles( 'all', 0, '', 'popular' ), 'sort orders' );
check( 'Çay' === $titles( 'album', 10, '', 'default' ) && '' === $titles( 'tag', 0, 'yok', 'default' ), 'album and tag filter' );

$GLOBALS['wp']['posts'][20] = array( 'post_type' => 'tm_playlist', 'post_status' => 'publish', 'post_title' => 'P' );
$GLOBALS['wp']['meta'][20]  = array( '_tm_playlist_songs' => array( 2, 3, 4, 1 ) );
check( 'Çay Zil' === $titles( 'saved', 0, '', 'default', 20 ), 'saved playlist keeps its order; drafts and songs without MP3 stay out' );
check( '' === $titles( 'saved', 0, '', 'default', 10 ), 'only a playlist can be used as one' );
$GLOBALS['wp']['posts'][20]['post_status'] = 'draft';
check( '' === $titles( 'saved', 0, '', 'default', 20 ), 'a draft playlist shows nothing' );

$playlist = new Playlist();
$request  = static fn( $id ) => new class( $id ) { public function __construct( private int $id ) {} public function get_param() { return $this->id; } };
$_SERVER['REMOTE_ADDR'] = '203.0.113.5';
check( true === $playlist->count_play( $request( 1 ) )['counted'] && false === $playlist->count_play( $request( 1 ) )['counted'] && '1' === $GLOBALS['wp']['meta'][1]['_tm_play_count'], 'a reload does not count twice' );
check( $playlist->count_play( $request( 4 ) ) instanceof WP_Error && $playlist->count_play( $request( 10 ) ) instanceof WP_Error, 'only published songs are counted' );

$GLOBALS['wp']['posts'][2]['post_title'] = '"><script>';
$attributes = array();
ob_start();
include dirname( __DIR__ ) . '/blocks/playlist/render.php';
$html = (string) ob_get_clean();
check( 2 === substr_count( $html, 'data-audio=' ) && ! str_contains( $html, '<script>' ), 'block renders and escapes' );
check( ! str_contains( $html, 'tm-pl-tabs' ), 'visitor lists are off by default' );
$GLOBALS['wp']['meta'][1] += array(
	'_tm_videos'    => array( array( 'youtube_id' => 'dQw4w9WgXcQ', 'label' => '' ) ),
	'_tm_book_pdf'  => 'https://example.org/book.pdf',
	'_tm_materials' => array( array( 'icon' => '🧩', 'title' => 'Etkinlik', 'type' => 'pdf', 'url' => 'https://example.org/e.pdf' ), array( 'title' => 'Boş', 'type' => 'pdf', 'url' => '' ) ),
);
$icons = static fn() => implode( '', array_column( Playlist::extras( 1 ), 'icon' ) );
check( '🎬📖🧩' === $icons(), 'icons for the parts the song page has' );
$GLOBALS['wp']['meta'][1]['_tm_hidden_sections'] = array( 'videos', 'materials' );
check( '📖' === $icons(), 'hidden sections get no icon' );
$attributes = array( 'accentColor' => '#123456', 'listBackground' => 'red;"><b>', 'showPageLink' => false );
ob_start();
include dirname( __DIR__ ) . '/blocks/playlist/render.php';
$html = (string) ob_get_clean();
check( str_contains( $html, '--sb-accent: #123456' ) && ! str_contains( $html, '<b>' ) && ! str_contains( $html, 'class="tm-pl-page"' ) && str_contains( $html, '#tm-book' ), 'colour and element settings' );

$GLOBALS['wp']['meta'][1]['_tm_year']       = '2015';
$GLOBALS['wp']['meta'][1]['_tm_play_count'] = '987';
$attributes = array( 'showNumbers' => false, 'listHeight' => 0 );
ob_start();
include dirname( __DIR__ ) . '/blocks/playlist/render.php';
$html = (string) ob_get_clean();
check( ! str_contains( $html, '987' ) && ! str_contains( $html, 'tm-pl-plays' ), 'visitors see no play counts' );
check( ! str_contains( $html, 'tm-pl-num' ) && str_contains( $html, '--tm-pl-list-height: none' ) && str_contains( $html, 'data-year="2015"' ), 'numbers off, no height limit, year of the song' );

$attributes = array( 'visitorLists' => true );
ob_start();
include dirname( __DIR__ ) . '/blocks/playlist/render.php';
$html = (string) ob_get_clean();
check( str_contains( $html, 'tm-pl-tabs' ) && 2 === substr_count( $html, 'data-tool="toggle"' ) && ! str_contains( $html, '<script>' ), 'visitor list controls' );

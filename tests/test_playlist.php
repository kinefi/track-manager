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
check( 1 === $playlist->count_play( $request( 1 ) )['plays'] && 1 === $playlist->count_play( $request( 1 ) )['plays'], 'a reload does not count twice' );
check( $playlist->count_play( $request( 4 ) ) instanceof WP_Error && $playlist->count_play( $request( 10 ) ) instanceof WP_Error, 'only published songs are counted' );

$GLOBALS['wp']['posts'][2]['post_title'] = '"><script>';
$attributes = array();
ob_start();
include dirname( __DIR__ ) . '/blocks/playlist/render.php';
$html = (string) ob_get_clean();
check( 2 === substr_count( $html, 'data-audio=' ) && ! str_contains( $html, '<script>' ), 'block renders and escapes' );
check( ! str_contains( $html, 'tm-pl-tabs' ), 'visitor lists are off by default' );
$attributes = array( 'visitorLists' => true );
ob_start();
include dirname( __DIR__ ) . '/blocks/playlist/render.php';
$html = (string) ob_get_clean();
check( str_contains( $html, 'tm-pl-tabs' ) && 2 === substr_count( $html, 'data-tool="toggle"' ) && ! str_contains( $html, '<script>' ), 'visitor list controls' );

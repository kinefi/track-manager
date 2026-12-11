<?php
require __DIR__ . '/wp_stubs.php';

use TrackManager\Catalog;

$titles = array_map( static fn( $t ) => array( 'title' => $t, 'year' => 0 ), array( 'Zil', 'İp', 'Çay', 'Irmak', 'Cam', 'Şarkı', 'Su' ) );
check( 'Cam Çay Irmak İp Su Şarkı Zil' === implode( ' ', array_column( Catalog::sort( $titles, 'alpha' ), 'title' ) ), 'Turkish alphabetical order' );

$song  = static fn( $title ) => array( 'post_type' => 'tm_track', 'post_status' => 'publish', 'post_title' => $title );
$album = static fn( $status ) => array( 'post_type' => 'tm_album', 'post_status' => $status, 'post_title' => 'A' );
$GLOBALS['wp']['posts'] = array(
	1 => $song( 'Yeni' ),
	2 => $song( 'Eski' ),
	3 => $song( 'Yılsız' ),
	4 => array( 'post_password' => 'x' ) + $song( 'Gizli' ),
	5 => array( 'post_status' => 'draft' ) + $song( 'Taslak' ),
	10 => $album( 'publish' ),
	11 => $album( 'publish' ),
	12 => $album( 'draft' ),
);
$GLOBALS['wp']['meta'] = array(
	10 => array( '_tm_release_year' => '2021' ),
	11 => array( '_tm_release_year' => '2017' ),
	12 => array( '_tm_release_year' => '1999' ),
	1  => array( '_tm_album_ids' => array( 10 ) ),
	2  => array(
		'_tm_album_ids'     => array( 10, 11, 12 ),
		'_tm_audio_url'     => 'https://example.org/a.mp3',
		'_tm_lyrics_chords' => '[C]Uç uç',
		'_tm_book_video'    => 'https://youtu.be/p4JRXqkh2dc',
		'_tm_game_embed'    => 'https://example.org/oyun/',
		'_tm_materials'     => array( array( 'preset' => 'piano', 'title' => 'Nota', 'type' => 'pdf', 'url' => 'https://example.org/n.pdf' ) ),
	),
);

$songs = Catalog::songs( 'oldest' );
check( array( 'Eski', 'Yeni', 'Yılsız' ) === array_column( $songs, 'title' ), 'published songs by oldest published album' );
check( 2017 === $songs[0]['year'] && 'Uç uç' === $songs[0]['lyrics'], 'year and searchable lyrics' );
check( array( 'mp3', 'chord', 'book', 'sheet', 'game' ) === $songs[0]['materials'], 'material icons' );
check( array() === $songs[1]['materials'], 'no materials, no icons' );

$GLOBALS['wp']['meta'][2]['_tm_hidden_sections'] = array( 'lyrics', 'book', 'materials', 'game' );
check( array( 'mp3' ) === Catalog::available( 2 ) && '' === Catalog::songs( 'oldest' )[0]['lyrics'], 'hidden sections do not count' );

$tag = (object) array( 'slug' => 'doga', 'name' => 'doğa' );
check( 'https://example.org/etiket/' === Catalog::tag_url( $tag ), 'tag archive without a catalogue page' );
$GLOBALS['wp']['options']['tm_settings']['default_tracks_all_url'] = 'https://example.org/oyun-katalog/';
check( 'https://example.org/oyun-katalog/?tm_etiket=doga' === Catalog::tag_url( $tag ), 'tag opens the filtered catalogue' );

$GLOBALS['wp']['post_terms'] = array( 'tm_tag' => array( $tag ) );
$GLOBALS['wp']['meta'][2]['_tm_plain_lyrics'] = '"><script>';
unset( $GLOBALS['wp']['meta'][2]['_tm_hidden_sections'] );
$attributes = array( 'view' => 'list', 'sort' => 'oldest' );
ob_start();
include dirname( __DIR__ ) . '/blocks/catalog/render.php';
$html = (string) ob_get_clean();
check( str_contains( $html, 'data-view="list"' ) && 3 === substr_count( $html, 'class="tm-cat-song"' ), 'block renders every song' );
check( str_contains( $html, 'data-tag="doga"' ) && ! str_contains( $html, '<script>' ), 'topic filter; lyrics escaped' );

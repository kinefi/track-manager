<?php
require __DIR__ . '/wp_stubs.php';

use TrackManager\Migration;
use TrackManager\ThemeTitle;

$GLOBALS['wp']['options']['tm_settings'] = array( 'show_feedback_default' => 0, 'default_hero_bg' => '#111111', 'default_piano_url' => 'https://example.org/piano' );
$GLOBALS['wp']['posts'][5]                = array( 'post_type' => 'tm_track', 'post_status' => 'publish', 'post_title' => 'Uçurtma' );
$GLOBALS['wp']['queried']                 = 5;
$GLOBALS['wp']['meta'][5]                 = array(
	'_tm_hero_bg'       => '#111111',
	'_tm_book_all'      => 'https://example.org/own',
	'_tm_lyrics_chords' => "[C]Uç\n[G]uç",
	'_tm_materials'     => array( array( 'title' => 'Piyano Notaları', 'type' => 'image', 'url' => 'https://example.org/n.jpg', 'archive_url' => 'https://example.org/piano' ) ),
);

( new Migration() )->maybe_upgrade();
check( ! isset( $GLOBALS['wp']['meta'][5]['_tm_hero_bg'] ), 'copied default removed' );
check( 'https://example.org/own' === $GLOBALS['wp']['meta'][5]['_tm_book_all'], 'own value kept' );
$material = $GLOBALS['wp']['meta'][5]['_tm_materials'][0];
check( 'piano' === $material['preset'] && '' === $material['archive_url'], 'drawer follows the setting again' );

$render = static function ( array $attributes = array() ): string {
	ob_start();
	include dirname( __DIR__ ) . '/blocks/track-card/render.php';
	return (string) ob_get_clean();
};

$html = $render();
check( ! str_contains( $html, 'tm-feedback-form' ), 'global "no feedback form" is respected' );
check( str_contains( $render( array( 'showFeedback' => true ) ), 'tm-feedback-form' ), 'block can override it' );
check( str_contains( $html, 'background-color: #111111' ) && str_contains( $html, 'href="https://example.org/piano"' ), 'defaults applied at render time' );
$GLOBALS['wp']['options']['tm_settings']['default_piano_url'] = 'https://example.org/new';
check( str_contains( $render(), 'href="https://example.org/new"' ), 'later setting changes reach old posts' );

check( 1 === substr_count( $html, '<h1' ), 'block theme: hero is the h1' );
$title = ( new ThemeTitle() )->hide_post_title( '<h1>x</h1>', array(), (object) array( 'context' => array( 'postId' => 5 ) ) );
check( '' === $title, 'theme post title removed' );
$GLOBALS['wp']['block_theme'] = false;
check( 1 === substr_count( $render(), '<h1' ), 'classic theme with the plugin template: hero is the h1' );
$GLOBALS['wp']['options']['tm_settings']['page_template'] = 'theme';
check( 0 === substr_count( $render(), '<h1' ), 'classic theme template: hero is an h2' );

// Uninstall keeps content unless explicitly told otherwise.
define( 'WP_UNINSTALL_PLUGIN', true );
$uninstall = static function (): void { include dirname( __DIR__ ) . '/uninstall.php'; };
$uninstall();
check( array() === $GLOBALS['wp']['deleted'] && isset( $GLOBALS['wp']['options']['tm_settings'] ), 'uninstall keeps everything' );
$GLOBALS['wp']['options']['tm_settings']['delete_content_on_uninstall'] = 1;
$uninstall();
check( array( 5 ) === $GLOBALS['wp']['deleted'] && array( 7, 7 ) === $GLOBALS['wp']['terms_deleted'], 'opt-in uninstall removes posts and tags' );

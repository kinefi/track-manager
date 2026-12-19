<?php
// Post types of users without the plain post capability get their own menus (core ticket 16808).
require __DIR__ . '/wp_stubs.php';

$menu = static function ( array $can ): array {
	$GLOBALS['wp']['can'] = $can;
	$GLOBALS['wp']['cpt'] = array();
	( new TrackManager\PostTypes() )->register_types();
	return array_map( static fn( $t ) => $GLOBALS['wp']['cpt'][ $t ]['show_in_menu'], array( 'tm_track', 'tm_album', 'tm_tour' ) );
};

check( array( 'track-manager', 'track-manager', 'track-manager' ) === $menu( array( 'edit_posts' ) ), 'editors keep the grouped menu' );
check( array( true, true, true ) === $menu( array( 'edit_tm_tracks' ) ), 'song editor: each type is its own menu' );

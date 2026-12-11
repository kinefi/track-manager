<?php
require __DIR__ . '/wp_stubs.php';

use TrackManager\Permissions;

$post_caps = static fn( array $names ) => array_fill_keys( $names, true );
$editor    = $post_caps( array( 'edit_posts', 'edit_others_posts', 'publish_posts', 'delete_posts', 'manage_categories' ) );
$author    = $post_caps( array( 'edit_posts', 'publish_posts', 'delete_posts' ) );
$grant     = static fn( array $caps, string $role ) => ( new Permissions() )->grant( $caps, array(), array(), (object) array( 'roles' => array( $role ) ) );

$got = $grant( $editor, 'editor' );
check( isset( $got['edit_tm_tracks'], $got['edit_others_tm_albums'], $got['publish_tm_tours'], $got['manage_tm_lists'], $got['tm_access'] ), 'default: editor as before' );
check( ! isset( $got['manage_tm_feedback'] ), 'default: feedback is for administrators' );
$got = $grant( $author, 'author' );
check( isset( $got['edit_tm_tracks'] ) && ! isset( $got['edit_others_tm_tracks'] ) && ! isset( $got['manage_tm_lists'] ), 'author keeps the WordPress limits' );
check( ! isset( $grant( array( 'read' => true ), 'subscriber' )['tm_access'] ), 'subscriber gets nothing' );

$GLOBALS['wp']['options']['tm_settings']['permissions'] = Permissions::sanitize(
	array(
		'editor' => array( '_' => '1', 'tracks' => '1', 'feedback' => '1', 'evil' => '1' ),
		'author' => array( '_' => '1' ),
	)
);
$got = $grant( $editor, 'editor' );
check( isset( $got['edit_tm_tracks'], $got['manage_tm_feedback'] ) && ! isset( $got['edit_tm_albums'] ) && ! isset( $got['manage_tm_lists'] ), 'table limits a role' );
check( ! isset( $grant( $author, 'author' )['tm_access'] ), 'no box ticked: no access' );
$got = $grant( $editor + array( 'manage_options' => true ), 'author' );
check( isset( $got['edit_tm_albums'], $got['manage_tm_lists'], $got['manage_tm_feedback'] ), 'administrators cannot be locked out' );

$guard = new Permissions();
check( 'x' === $guard->guard_illustrators( 'x', 'tm_illustrator' ), 'seeding is not blocked' );
$GLOBALS['wp']['rest'] = true;
check( $guard->guard_illustrators( 'x', 'tm_illustrator' ) instanceof WP_Error && 'x' === $guard->guard_illustrators( 'x', 'tm_tag' ), 'editor cannot add illustrators without permission' );
$GLOBALS['wp']['can'] = array( 'manage_tm_lists' );
check( 'x' === $guard->guard_illustrators( 'x', 'tm_illustrator' ), 'allowed with permission' );

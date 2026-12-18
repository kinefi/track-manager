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

// Song editor role.
$caps = Permissions::role_caps();
foreach ( array( 'edit_posts', 'publish_posts', 'edit_pages', 'moderate_comments', 'manage_options', 'edit_tm_albums', 'edit_tm_tours', 'edit_others_tm_tracks', 'manage_tm_lists', 'manage_tm_feedback' ) as $cap ) {
	check( ! isset( $caps[ $cap ] ), "song editor has no $cap" );
}
check( isset( $caps['edit_tm_tracks'], $caps['publish_tm_tracks'], $caps['upload_files'], $caps['tm_access'] ), 'song editor can enter songs and upload' );
$perm = new Permissions();
$perm->sync_role();
check( isset( $GLOBALS['wp']['roles']['tm_song_editor'] ) && '1' === get_option( 'tm_role_version' ), 'role created once' );
$GLOBALS['wp']['roles']['tm_song_editor']->caps = array( 'read' => true );
$perm->sync_role();
check( array( 'read' => true ) === $GLOBALS['wp']['roles']['tm_song_editor']->caps, 'not rewritten on every request' );
$GLOBALS['wp']['options']['tm_role_version'] = '0';
$perm->sync_role();
check( isset( $GLOBALS['wp']['roles']['tm_song_editor']->caps['publish_tm_tracks'] ), 'existing role brought up to date' );
$editor_user = (object) array( 'roles' => array( 'tm_song_editor' ) );
check( 'https://example.org/wp-admin/edit.php?post_type=tm_track' === $perm->login_redirect( 'x', '', $editor_user ), 'lands on the song list' );
check( 'x' === $perm->login_redirect( 'x', '', (object) array( 'roles' => array( 'editor' ) ) ) && 'x' === $perm->login_redirect( 'x', 'back', $editor_user ), 'others and explicit targets untouched' );

// The table shows the song editor as a fixed row.
function wp_roles() { return (object) array( 'roles' => array( 'author' => array( 'name' => 'Author', 'capabilities' => array( 'edit_posts' => true ) ), 'tm_song_editor' => array( 'name' => 'Song Editor', 'capabilities' => Permissions::role_caps() ) ) ); }
function translate_user_role( $n ) { return $n; }
function checked( $v ) { if ( $v ) { echo 'checked'; } }
ob_start();
Permissions::render_table();
$table = (string) ob_get_clean();
check( 1 === substr_count( $table, 'name="tm_settings[permissions][author]' ) / 6 && ! str_contains( $table, 'permissions][tm_song_editor' ), 'roles with post caps are editable, song editor is not submitted' );
$row = substr( $table, (int) strpos( $table, 'Şarkı Editörü</th>' ) );
check( str_contains( $table, 'Şarkı Editörü</th>' ) && 5 === substr_count( $row, ' disabled' ) && 1 === substr_count( $row, 'checked>' ), 'song editor row: only songs, locked' );

// Core flaw: "Add New" of a post type in a custom menu is refused without edit_posts.
$GLOBALS['pagenow'] = 'post-new.php';
$_GET['post_type']  = 'tm_track';
$GLOBALS['wp']['can'] = array( 'edit_tm_tracks' );
$GLOBALS['wp']['removed_submenu'] = array();
$perm->allow_new_item_page();
check( array( array( 'edit.php', 'post-new.php' ) ) === $GLOBALS['wp']['removed_submenu'], 'new song page unblocked for the song editor' );
$GLOBALS['wp']['removed_submenu'] = array();
$GLOBALS['wp']['can'] = array();
$perm->allow_new_item_page();
check( array() === $GLOBALS['wp']['removed_submenu'], 'no create capability: left alone' );
$GLOBALS['wp']['can'] = array( 'edit_tm_tracks' );
$_GET['post_type'] = 'page';
$perm->allow_new_item_page();
$GLOBALS['pagenow'] = 'edit.php'; $_GET['post_type'] = 'tm_track';
$perm->allow_new_item_page();
$GLOBALS['wp']['can'] = array( 'edit_tm_tracks', 'edit_posts' );
$GLOBALS['pagenow'] = 'post-new.php';
$perm->allow_new_item_page();
check( array() === $GLOBALS['wp']['removed_submenu'], 'other post types, other pages and normal editors untouched' );

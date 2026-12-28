<?php
/**
 * Fired when the plugin is deleted. Content is KEPT unless "delete all content" was switched on in the settings.
 *
 * @package TrackManager
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$tm_settings = get_option( 'tm_settings', [] );
if ( ! is_array( $tm_settings ) || empty( $tm_settings['delete_content_on_uninstall'] ) ) {
	return;
}

$tm_posts = get_posts(
	[
		'post_type'   => [ 'tm_track', 'tm_album', 'tm_tour', 'tm_playlist', 'tm_feedback' ],
		'post_status' => array_values( get_post_stati() ),
		'numberposts' => -1,
		'fields'      => 'ids',
	]
);
foreach ( $tm_posts as $tm_post_id ) {
	wp_delete_post( (int) $tm_post_id, true );
}

// The plugin is not loaded during uninstall, so the taxonomies have to be registered to reach their terms.
foreach ( [ 'tm_tag', 'tm_illustrator' ] as $tm_taxonomy ) {
	register_taxonomy( $tm_taxonomy, [] );
	$tm_terms = get_terms(
		[
			'taxonomy'   => $tm_taxonomy,
			'hide_empty' => false,
			'fields'     => 'ids',
		]
	);
	if ( is_array( $tm_terms ) ) {
		foreach ( $tm_terms as $tm_term_id ) {
			wp_delete_term( (int) $tm_term_id, $tm_taxonomy );
		}
	}
}

delete_option( 'tm_section_titles' );
delete_option( 'tm_illustrators_seeded' );
delete_option( 'tm_settings' );
delete_option( 'tm_db_version' );
delete_option( 'tm_role_version' );
remove_role( 'tm_song_editor' );
delete_transient( 'tm_update_release' );

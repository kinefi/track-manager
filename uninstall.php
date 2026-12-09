<?php
/**
 * Fired when the plugin is uninstalled via WordPress admin.
 *
 * @package TrackManager
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// 1. Delete plugin settings option
delete_option( 'tm_settings' );

// 2. Delete all custom post type entries (tm_track, tm_album, tm_tour) and their post meta
$tm_post_types = [ 'tm_track', 'tm_album', 'tm_tour' ];
foreach ( $tm_post_types as $tm_post_type ) {
	$tm_posts = get_posts(
		[
			'post_type'      => $tm_post_type,
			'post_status'    => 'any',
			'numberposts'    => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		]
	);

	foreach ( $tm_posts as $tm_post_id ) {
		wp_delete_post( (int) $tm_post_id, true );
	}
}

// 3. Delete all custom taxonomy terms (tm_tag)
if ( taxonomy_exists( 'tm_tag' ) ) {
	$tm_terms = get_terms(
		[
			'taxonomy'   => 'tm_tag',
			'hide_empty' => false,
			'fields'     => 'ids',
		]
	);

	if ( is_array( $tm_terms ) ) {
		foreach ( $tm_terms as $tm_term_id ) {
			wp_delete_term( (int) $tm_term_id, 'tm_tag' );
		}
	}
}

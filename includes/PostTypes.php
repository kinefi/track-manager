<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final readonly class PostTypes {
	public function register(): void {
		add_action( 'init', [ $this, 'register_types' ] );
	}

	/**
	 * Songs, albums and tours sit under the "Track Manager" menu. WordPress refuses the "New" page of a post type
	 * in a custom menu to users without the plain "edit_posts" capability, e.g. the Song Editor role, with "not
	 * allowed to access this page" (core ticket 16808). Those users get each type as its own menu instead, which
	 * works. Everyone else keeps the grouped menu.
	 */
	private static function menu_parent(): string|bool {
		return current_user_can( 'edit_posts' ) ? AdminMenu::MENU_SLUG : true;
	}

	public function register_types(): void {
		$this->register_taxonomy();
		$this->register_track_cpt();
		$this->register_album_cpt();
		$this->register_tour_cpt();
		$this->register_playlist_cpt();
	}

	/** A hand-picked, ordered list of songs for the playlist block. It has no page of its own. */
	private function register_playlist_cpt(): void {
		register_post_type(
			'tm_playlist',
			[
				'labels'        => [
					'name'          => __( 'Playlistler', 'track-manager' ),
					'singular_name' => __( 'Playlist', 'track-manager' ),
					'add_new'       => __( 'Yeni Playlist Ekle', 'track-manager' ),
					'add_new_item'  => __( 'Yeni Playlist Ekle', 'track-manager' ),
					'edit_item'     => __( 'Playlisti Düzenle', 'track-manager' ),
					'all_items'     => __( 'Playlistler', 'track-manager' ),
				],
				'public'        => false,
				'show_ui'       => true,
				'show_in_rest'  => true,
				'show_in_menu'  => self::menu_parent(),
				'supports'      => [ 'title', 'editor', 'custom-fields' ],
				'template'      => [
					[ 'track-manager/playlist-editor' ],
				],
				'template_lock' => 'all',
				'capability_type' => [ 'tm_playlist', 'tm_playlists' ],
				'map_meta_cap'    => true,
			]
		);
	}

	private function register_taxonomy(): void {
		register_taxonomy(
			'tm_tag',
			[ 'tm_track', 'tm_album', 'tm_tour' ],
			[
				'labels'            => [
					'name'          => __( 'Müzik Etiketleri', 'track-manager' ),
					'singular_name' => __( 'Müzik Etiketi', 'track-manager' ),
					'search_items'  => __( 'Etiket Ara', 'track-manager' ),
					'all_items'     => __( 'Tüm Etiketler', 'track-manager' ),
					'edit_item'     => __( 'Etiketi Düzenle', 'track-manager' ),
					'add_new_item'  => __( 'Yeni Etiket Ekle', 'track-manager' ),
				],
				'hierarchical'      => false,
				'show_ui'           => true,
				'show_in_menu'      => true === self::menu_parent(),
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'capabilities'      => [
					'manage_terms' => 'manage_tm_lists',
					'edit_terms'   => 'manage_tm_lists',
					'delete_terms' => 'manage_tm_lists',
					'assign_terms' => 'tm_access',
				],
				'rewrite'           => [ 'slug' => 'muzik-etiketi' ],
			]
		);
	}

	private function register_track_cpt(): void {
		register_post_type(
			'tm_track',
			[
				'labels'       => [
					'name'          => __( 'Şarkılar', 'track-manager' ),
					'singular_name' => __( 'Şarkı', 'track-manager' ),
					'add_new'       => __( 'Yeni Şarkı Ekle', 'track-manager' ),
					'add_new_item'  => __( 'Yeni Şarkı Ekle', 'track-manager' ),
					'edit_item'     => __( 'Şarkıyı Düzenle', 'track-manager' ),
					'all_items'     => __( 'Şarkılar', 'track-manager' ),
				],
				'public'       => true,
				'has_archive'  => true,
				'show_in_rest' => true,
				'show_in_menu' => self::menu_parent(),
				'supports'     => [ 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'custom-fields' ],
				'rewrite'      => [ 'slug' => 'sarkilar' ],
				'template'     => [
					[ 'track-manager/track-card' ],
				],
				'capability_type' => [ 'tm_track', 'tm_tracks' ],
				'map_meta_cap'    => true,
			]
		);
	}

	private function register_album_cpt(): void {
		register_post_type(
			'tm_album',
			[
				'labels'       => [
					'name'          => __( 'Albümler', 'track-manager' ),
					'singular_name' => __( 'Albüm', 'track-manager' ),
					'add_new'       => __( 'Yeni Albüm Ekle', 'track-manager' ),
					'add_new_item'  => __( 'Yeni Albüm Ekle', 'track-manager' ),
					'edit_item'     => __( 'Albümü Düzenle', 'track-manager' ),
					'all_items'     => __( 'Albümler', 'track-manager' ),
				],
				'public'       => true,
				'has_archive'  => true,
				'show_in_rest' => true,
				'show_in_menu' => self::menu_parent(),
				'supports'     => [ 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'custom-fields' ],
				'rewrite'      => [ 'slug' => 'albumler' ],
				'template'     => [
					[ 'track-manager/album-card' ],
				],
				'capability_type' => [ 'tm_album', 'tm_albums' ],
				'map_meta_cap'    => true,
			]
		);
	}

	private function register_tour_cpt(): void {
		register_post_type(
			'tm_tour',
			[
				'labels'       => [
					'name'          => __( 'Turneler', 'track-manager' ),
					'singular_name' => __( 'Turne', 'track-manager' ),
					'add_new'       => __( 'Yeni Turne Ekle', 'track-manager' ),
					'add_new_item'  => __( 'Yeni Turne Ekle', 'track-manager' ),
					'edit_item'     => __( 'Turneyi Düzenle', 'track-manager' ),
					'all_items'     => __( 'Turneler', 'track-manager' ),
				],
				'public'       => true,
				'has_archive'  => true,
				'show_in_rest' => true,
				'show_in_menu' => self::menu_parent(),
				'supports'     => [ 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'custom-fields' ],
				'rewrite'      => [ 'slug' => 'turneler' ],
				'template'     => [
					[ 'track-manager/tour-card' ],
				],
				'capability_type' => [ 'tm_tour', 'tm_tours' ],
				'map_meta_cap'    => true,
			]
		);
	}
}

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

	public function register_types(): void {
		$this->register_taxonomy();
		$this->register_album_cpt();
		$this->register_track_cpt();
		$this->register_tour_cpt();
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
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => [ 'slug' => 'muzik-etiketi' ],
			]
		);
	}

	private function register_album_cpt(): void {
		register_post_type(
			'tm_album',
			[
				'labels'        => [
					'name'          => __( 'Albümler', 'track-manager' ),
					'singular_name' => __( 'Albüm', 'track-manager' ),
					'add_new'       => __( 'Yeni Albüm Ekle', 'track-manager' ),
					'add_new_item'  => __( 'Yeni Albüm Ekle', 'track-manager' ),
					'edit_item'     => __( 'Albümü Düzenle', 'track-manager' ),
					'all_items'     => __( 'Tüm Albümler', 'track-manager' ),
				],
				'public'        => true,
				'has_archive'   => true,
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-album',
				'menu_position' => 20,
				'supports'      => [ 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ],
				'rewrite'       => [ 'slug' => 'albumler' ],
				'template'      => [
					[ 'track-manager/album-card' ],
				],
			]
		);
	}

	private function register_track_cpt(): void {
		register_post_type(
			'tm_track',
			[
				'labels'        => [
					'name'          => __( 'Şarkılar', 'track-manager' ),
					'singular_name' => __( 'Şarkı', 'track-manager' ),
					'add_new'       => __( 'Yeni Şarkı Ekle', 'track-manager' ),
					'add_new_item'  => __( 'Yeni Şarkı Ekle', 'track-manager' ),
					'edit_item'     => __( 'Şarkıyı Düzenle', 'track-manager' ),
					'all_items'     => __( 'Tüm Şarkılar', 'track-manager' ),
				],
				'public'        => true,
				'has_archive'   => true,
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-format-audio',
				'menu_position' => 21,
				'supports'      => [ 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ],
				'rewrite'       => [ 'slug' => 'sarkilar' ],
				'template'      => [
					[ 'track-manager/track-card' ],
				],
			]
		);
	}

	private function register_tour_cpt(): void {
		register_post_type(
			'tm_tour',
			[
				'labels'        => [
					'name'          => __( 'Turneler', 'track-manager' ),
					'singular_name' => __( 'Turne', 'track-manager' ),
					'add_new'       => __( 'Yeni Turne Ekle', 'track-manager' ),
					'add_new_item'  => __( 'Yeni Turne Ekle', 'track-manager' ),
					'edit_item'     => __( 'Turneyi Düzenle', 'track-manager' ),
					'all_items'     => __( 'Tüm Turneler', 'track-manager' ),
				],
				'public'        => true,
				'has_archive'   => true,
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-tickets-alt',
				'menu_position' => 22,
				'supports'      => [ 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ],
				'rewrite'       => [ 'slug' => 'turneler' ],
				'template'      => [
					[ 'track-manager/tour-card' ],
				],
			]
		);
	}
}

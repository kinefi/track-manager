<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Editable choice lists: illustrators (a taxonomy) and section headings (an option).
 */
final class Lists {
	public const ILLUSTRATOR   = 'tm_illustrator';
	public const TITLES_OPTION = 'tm_section_titles';
	public const SEEDED_OPTION = 'tm_illustrators_seeded';
	public const SECTIONS      = [ 'book', 'materials', 'game', 'videos', 'drawers' ];

	private const ILLUSTRATORS = [
		'Mina Ada Yancı',
		'Anastasia Kurtuluş',
		'Özüm Baykaş',
		'Ceylan Ekin Işık',
		'Osman Gez',
		'Ulaş Gürer',
		'Günsu Ozan',
		'Atölye Re',
		'Zümrüt Doğan',
		'Eda Dereci',
	];

	public function register(): void {
		add_action( 'init', [ $this, 'register_lists' ], 11 );
		add_action( 'init', [ $this, 'seed_illustrators' ], 31 );
		add_action( 'rest_api_init', [ $this, 'register_route' ] );
	}

	/** Saving the heading lists, for everyone allowed to manage lists. */
	public function register_route(): void {
		register_rest_route(
			'track-manager/v1',
			'/section-titles',
			[
				'methods'             => 'POST',
				'permission_callback' => static fn(): bool => current_user_can( 'manage_tm_lists' ),
				'callback'            => [ $this, 'save_titles' ],
			]
		);
	}

	public function save_titles( object $request ): array {
		$titles = self::sanitize_titles( $request->get_json_params() );
		update_option( self::TITLES_OPTION, $titles );
		return $titles;
	}

	public function register_lists(): void {
		register_taxonomy(
			self::ILLUSTRATOR,
			[ 'tm_track' ],
			[
				'labels'            => [
					'name'          => __( 'Çizerler', 'track-manager' ),
					'singular_name' => __( 'Çizer', 'track-manager' ),
					'add_new_item'  => __( 'Yeni Çizer Ekle', 'track-manager' ),
					'edit_item'     => __( 'Çizeri Düzenle', 'track-manager' ),
				],
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => ! current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'capabilities'      => [
					'manage_terms' => 'manage_tm_lists',
					'edit_terms'   => 'manage_tm_lists',
					'delete_terms' => 'manage_tm_lists',
					'assign_terms' => 'tm_access',
				],
			]
		);

		register_setting(
			'tm_lists',
			self::TITLES_OPTION,
			[
				'type'              => 'object',
				'default'           => self::default_titles(),
				'sanitize_callback' => [ self::class, 'sanitize_titles' ],
				'show_in_rest'      => [
					'schema' => [
						'type'       => 'object',
						'properties' => array_fill_keys(
							self::SECTIONS,
							[
								'type'  => 'array',
								'items' => [ 'type' => 'string' ],
							]
						),
					],
				],
			]
		);
	}

	public function seed_illustrators(): void {
		if ( get_option( self::SEEDED_OPTION ) ) {
			return;
		}
		foreach ( self::ILLUSTRATORS as $name ) {
			if ( ! term_exists( $name, self::ILLUSTRATOR ) ) {
				wp_insert_term( $name, self::ILLUSTRATOR );
			}
		}
		// Only once, so names removed later stay removed.
		update_option( self::SEEDED_OPTION, 1 );
	}

	public static function default_titles(): array {
		return [
			'book'      => [ __( 'Hikaye kitabı', 'track-manager' ), __( 'Resimli Hikaye', 'track-manager' ) ],
			'materials' => [ __( 'Öğretmenler İçin', 'track-manager' ), __( 'Sınıf Materyalleri', 'track-manager' ) ],
			'game'      => [ __( 'Etkileşimli Oyun', 'track-manager' ), __( 'Oyun Zamanı', 'track-manager' ) ],
			'videos'    => [
				__( 'Video-Klip', 'track-manager' ),
				__( 'Konser Videosu', 'track-manager' ),
				__( 'Karaoke Videosu', 'track-manager' ),
				__( 'Piyano Çalım Videosu', 'track-manager' ),
				__( 'Ritmik Eşlik Videosu', 'track-manager' ),
			],
			'drawers'   => [
				__( 'Etkinlik Kitabı Çalışması', 'track-manager' ),
				__( 'Ritmik Eşlik Videosu', 'track-manager' ),
				__( 'Piyano Notaları', 'track-manager' ),
				__( 'Melodika / Flüt Notaları', 'track-manager' ),
				__( 'Sözsüz Altyapı', 'track-manager' ),
			],
		];
	}

	public static function titles(): array {
		$saved = get_option( self::TITLES_OPTION, [] );
		return array_merge( self::default_titles(), is_array( $saved ) ? $saved : [] );
	}

	public static function sanitize_titles( mixed $value ): array {
		$out = [];
		foreach ( self::SECTIONS as $section ) {
			if ( isset( $value[ $section ] ) && is_array( $value[ $section ] ) ) {
				$out[ $section ] = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $value[ $section ] ) ) ) );
			}
		}
		return $out;
	}
}

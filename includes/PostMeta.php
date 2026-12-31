<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final readonly class PostMeta {
	public function register(): void {
		add_action( 'init', [ $this, 'register_meta_fields' ], 20 );
	}

	public function register_meta_fields(): void {
		$auth_callback = static fn( bool $allowed, string $meta_key, int $post_id ): bool => current_user_can( 'edit_post', $post_id );

		// Shared meta across tm_track, tm_album, tm_tour
		foreach ( [ 'tm_track', 'tm_album', 'tm_tour' ] as $post_type ) {
			register_post_meta(
				$post_type,
				'_tm_hero_bg',
				[
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => static fn( mixed $val ): string => sanitize_hex_color( (string) $val ) ?: '',
					'auth_callback'     => $auth_callback,
				]
			);

			register_post_meta(
				$post_type,
				'_tm_subtitle',
				[
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => static fn( mixed $val ): string => sanitize_textarea_field( (string) $val ),
					'auth_callback'     => $auth_callback,
				]
			);

			register_post_meta(
				$post_type,
				'_tm_videos',
				[
					'type'          => 'array',
					'single'        => true,
					'default'       => [],
					'show_in_rest'  => [
						'schema' => [
							'type'  => 'array',
							'items' => [
								'type'       => 'object',
								'properties' => [
									'label'      => [ 'type' => 'string' ],
									'youtube_id' => [ 'type' => 'string' ],
								],
							],
						],
					],
					'sanitize_callback' => [ Sanitizer::class, 'videos' ],
					'auth_callback' => $auth_callback,
				]
			);
		}

		// Track & Album shared meta
		foreach ( [ 'tm_track', 'tm_album' ] as $post_type ) {
			register_post_meta(
				$post_type,
				'_tm_streaming',
				[
					'type'          => 'object',
					'single'        => true,
					'default'       => [],
					'show_in_rest'  => [
						'schema' => [
							'type'       => 'object',
							'properties' => [
								'spotify'     => [ 'type' => 'string' ],
								'youtube'     => [ 'type' => 'string' ],
								'apple_music' => [ 'type' => 'string' ],
								'deezer'      => [ 'type' => 'string' ],
							],
						],
					],
					'sanitize_callback' => [ Sanitizer::class, 'streaming' ],
					'auth_callback' => $auth_callback,
				]
			);

			register_post_meta(
				$post_type,
				'_tm_book_title',
				[
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => static fn( mixed $val ): string => sanitize_text_field( (string) $val ),
					'auth_callback'     => $auth_callback,
				]
			);

			register_post_meta(
				$post_type,
				'_tm_book_desc',
				[
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => static fn( mixed $val ): string => sanitize_textarea_field( (string) $val ),
					'auth_callback'     => $auth_callback,
				]
			);

			register_post_meta(
				$post_type,
				'_tm_book_embed',
				[
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => static fn( mixed $val ): string => esc_url_raw( (string) $val ),
					'auth_callback'     => $auth_callback,
				]
			);

			register_post_meta(
				$post_type,
				'_tm_book_pdf',
				[
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => static fn( mixed $val ): string => esc_url_raw( (string) $val ),
					'auth_callback'     => $auth_callback,
				]
			);

			register_post_meta(
				$post_type,
				'_tm_book_buy',
				[
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => static fn( mixed $val ): string => esc_url_raw( (string) $val ),
					'auth_callback'     => $auth_callback,
				]
			);

			register_post_meta(
				$post_type,
				'_tm_book_all',
				[
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => static fn( mixed $val ): string => esc_url_raw( (string) $val ),
					'auth_callback'     => $auth_callback,
				]
			);
		}

		// Track-specific meta
		foreach ( [ '_tm_book_video' => 'sanitize_text_field', '_tm_game_height' => [ Sanitizer::class, 'height' ], '_tm_game_width' => [ Sanitizer::class, 'width' ] ] as $key => $sanitize ) {
			register_post_meta(
				'tm_track',
				$key,
				[
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => $sanitize,
					'auth_callback'     => $auth_callback,
				]
			);
		}

		register_post_meta(
			'tm_track',
			'_tm_hidden_sections',
			[
				'type'              => 'array',
				'single'            => true,
				'default'           => [],
				'show_in_rest'      => [
					'schema' => [
						'type'  => 'array',
						'items' => [ 'type' => 'string' ],
					],
				],
				'sanitize_callback' => [ Sanitizer::class, 'sections' ],
				'auth_callback'     => $auth_callback,
			]
		);

		register_post_meta(
			'tm_playlist',
			Playlist::SONGS_META,
			[
				'type'              => 'array',
				'single'            => true,
				'default'           => [],
				'show_in_rest'      => [
					'schema' => [
						'type'  => 'array',
						'items' => [ 'type' => 'integer' ],
					],
				],
				'sanitize_callback' => [ Sanitizer::class, 'ids' ],
				'auth_callback'     => $auth_callback,
			]
		);

		register_post_meta(
			'tm_track',
			'_tm_year',
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $auth_callback,
			]
		);

		register_post_meta(
			'tm_track',
			'_tm_album_ids',
			[
				'type'          => 'array',
				'single'        => true,
				'default'       => [],
				'show_in_rest'  => [
					'schema' => [
						'type'  => 'array',
						'items' => [ 'type' => 'integer' ],
					],
				],
				'sanitize_callback' => [ Sanitizer::class, 'ids' ],
				'auth_callback' => $auth_callback,
			]
		);

		register_post_meta(
			'tm_track',
			'_tm_tour_ids',
			[
				'type'          => 'array',
				'single'        => true,
				'default'       => [],
				'show_in_rest'  => [
					'schema' => [
						'type'  => 'array',
						'items' => [ 'type' => 'integer' ],
					],
				],
				'sanitize_callback' => [ Sanitizer::class, 'ids' ],
				'auth_callback' => $auth_callback,
			]
		);

		register_post_meta(
			'tm_track',
			'_tm_duration',
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( mixed $val ): string => sanitize_text_field( (string) $val ),
				'auth_callback'     => $auth_callback,
			]
		);

		register_post_meta(
			'tm_track',
			'_tm_audio_url',
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( mixed $val ): string => esc_url_raw( (string) $val ),
				'auth_callback'     => $auth_callback,
			]
		);

		register_post_meta(
			'tm_track',
			'_tm_lyrics_chords',
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( mixed $val ): string => sanitize_textarea_field( (string) $val ),
				'auth_callback'     => $auth_callback,
			]
		);

		register_post_meta(
			'tm_track',
			'_tm_plain_lyrics',
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( mixed $val ): string => sanitize_textarea_field( (string) $val ),
				'auth_callback'     => $auth_callback,
			]
		);

		register_post_meta(
			'tm_track',
			'_tm_materials_title',
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( mixed $val ): string => sanitize_text_field( (string) $val ),
				'auth_callback'     => $auth_callback,
			]
		);

		register_post_meta(
			'tm_track',
			'_tm_materials',
			[
				'type'          => 'array',
				'single'        => true,
				'default'       => [],
				'show_in_rest'  => [
					'schema' => [
						'type'  => 'array',
						'items' => [
							'type'       => 'object',
							'properties' => [
								'preset'        => [ 'type' => 'string' ],
								'icon'          => [ 'type' => 'string' ],
								'title'         => [ 'type' => 'string' ],
								'type'          => [ 'type' => 'string' ],
								'desc'          => [ 'type' => 'string' ],
								'url'           => [ 'type' => 'string' ],
								'btn_label'     => [ 'type' => 'string' ],
								'archive_url'   => [ 'type' => 'string' ],
								'archive_label' => [ 'type' => 'string' ],
							],
						],
					],
				],
				'sanitize_callback' => [ Sanitizer::class, 'materials' ],
				'auth_callback' => $auth_callback,
			]
		);

		register_post_meta(
			'tm_track',
			'_tm_game_title',
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( mixed $val ): string => sanitize_text_field( (string) $val ),
				'auth_callback'     => $auth_callback,
			]
		);

		register_post_meta(
			'tm_track',
			'_tm_game_embed',
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( mixed $val ): string => esc_url_raw( (string) $val ),
				'auth_callback'     => $auth_callback,
			]
		);

		register_post_meta(
			'tm_track',
			'_tm_game_all',
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( mixed $val ): string => esc_url_raw( (string) $val ),
				'auth_callback'     => $auth_callback,
			]
		);

		// Album-specific meta
		register_post_meta(
			'tm_album',
			'_tm_release_year',
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( mixed $val ): string => sanitize_text_field( (string) $val ),
				'auth_callback'     => $auth_callback,
			]
		);

		register_post_meta(
			'tm_album',
			'_tm_record_label',
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( mixed $val ): string => sanitize_text_field( (string) $val ),
				'auth_callback'     => $auth_callback,
			]
		);

		// Tour-specific meta
		register_post_meta(
			'tm_tour',
			'_tm_tour_dates_label',
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( mixed $val ): string => sanitize_text_field( (string) $val ),
				'auth_callback'     => $auth_callback,
			]
		);

		register_post_meta(
			'tm_tour',
			'_tm_tour_stops',
			[
				'type'          => 'array',
				'single'        => true,
				'default'       => [],
				'show_in_rest'  => [
					'schema' => [
						'type'  => 'array',
						'items' => [
							'type'       => 'object',
							'properties' => [
								'date'       => [ 'type' => 'string' ],
								'city'       => [ 'type' => 'string' ],
								'venue'      => [ 'type' => 'string' ],
								'ticket_url' => [ 'type' => 'string' ],
							],
						],
					],
				],
				'sanitize_callback' => [ Sanitizer::class, 'tour_stops' ],
				'auth_callback' => $auth_callback,
			]
		);
	}
}

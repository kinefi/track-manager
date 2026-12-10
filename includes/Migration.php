<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Up to 1.3.1 the editor copied global defaults into every post. 1.4.0 empties the copies that still equal
 * the current default, so those posts follow the settings again. Values you changed per post are kept.
 */
final class Migration {
	public const OPTION  = 'tm_db_version';
	public const VERSION = '1.4.0';

	private const SEEDED_BOOK_DESC = 'Bu şarkının hikaye kitabını iki sayfa yan yana olacak şekilde inceleyebilir, PDF olarak indirebilir veya edinebilirsiniz.';

	private const PRESET_TITLES = [
		'Etkinlik Kitabı Çalışması' => 'activities',
		'Ritmik Eşlik Videosu'      => 'rhythm',
		'Piyano Notaları'           => 'piano',
		'Melodika / Flüt Notaları'  => 'melodica',
		'Sözsüz Altyapı'            => 'karaoke',
	];

	public function register(): void {
		add_action( 'init', [ $this, 'maybe_upgrade' ], 30 );
	}

	public function maybe_upgrade(): void {
		if ( version_compare( (string) get_option( self::OPTION, '0' ), self::VERSION, '>=' ) ) {
			return;
		}

		$settings = AdminMenu::get_settings();
		$ids      = get_posts(
			[
				'post_type'   => [ 'tm_track', 'tm_album', 'tm_tour' ],
				'post_status' => array_values( get_post_stati() ),
				'numberposts' => -1,
				'fields'      => 'ids',
			]
		);

		foreach ( $ids as $id ) {
			$this->upgrade_post( (int) $id, $settings );
		}

		update_option( self::OPTION, self::VERSION );
	}

	public function upgrade_post( int $id, array $settings ): void {
		$copies = [
			'_tm_hero_bg'         => $settings['default_hero_bg'],
			'_tm_book_all'        => $settings['default_books_all_url'],
			'_tm_game_all'        => $settings['default_games_all_url'],
			'_tm_materials_title' => $settings['default_materials_title'],
			'_tm_book_desc'       => self::SEEDED_BOOK_DESC,
			'_tm_book_title'      => 'Hikaye kitabı',
			'_tm_game_title'      => 'Etkileşimli Oyun',
		];
		foreach ( $copies as $key => $default ) {
			if ( '' !== $default && 0 === strcasecmp( (string) get_post_meta( $id, $key, true ), (string) $default ) ) {
				delete_post_meta( $id, $key );
			}
		}

		$materials = get_post_meta( $id, '_tm_materials', true );
		if ( ! is_array( $materials ) || [] === $materials ) {
			return;
		}

		$materials = Sanitizer::materials( $materials );
		foreach ( $materials as &$material ) {
			if ( '' === $material['preset'] ) {
				$material['preset'] = self::PRESET_TITLES[ $material['title'] ] ?? '';
			}
			$default = '' !== $material['preset'] ? TemplateHelper::preset_archive_url( $material['preset'], $settings ) : '';
			if ( '' !== $default && $material['archive_url'] === $default ) {
				$material['archive_url'] = '';
			}
		}
		unset( $material );

		update_post_meta( $id, '_tm_materials', wp_slash( $materials ) );
	}
}

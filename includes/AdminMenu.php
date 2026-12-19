<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final readonly class AdminMenu {
	public const MENU_SLUG  = 'track-manager';
	public const OPTION_KEY = 'tm_settings';
	public const SETTINGS_SLUG = 'tm-settings';

	public static function get_settings(): array {
		$defaults = [
			'default_hero_bg'         => '#b9b74a',
			'accent_color'            => '#C84B31',
			'surface_cream'           => '#FDFDF2',
			'surface_peach'           => '#F4DFB8',
			'default_materials_title' => __( 'Öğretmenler İçin', 'track-manager' ),
			'default_books_all_url'   => '',
			'default_book_buy_url'    => '',
			'default_games_all_url'   => '',
			'default_tracks_all_url'  => '',
			'default_activities_url'  => '',
			'default_rhythm_url'      => '',
			'default_piano_url'       => '',
			'default_melodica_url'    => '',
			'default_karaoke_url'     => '',
			'show_feedback_default'   => 1,
			'default_book_desc'       => __( 'Bu şarkının hikaye kitabını iki sayfa yan yana olacak şekilde inceleyebilir, PDF olarak indirebilir veya edinebilirsiniz.', 'track-manager' ),
			'page_template'           => 'plugin',
			'delete_content_on_uninstall' => 0,
		];

		$saved = get_option( self::OPTION_KEY, [] );
		return wp_parse_args( is_array( $saved ) ? $saved : [], $defaults );
	}

	public function register(): void {
		add_action( 'admin_menu', [ $this, 'register_menus' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
		add_filter( 'parent_file', [ $this, 'fix_taxonomy_parent_menu' ] );
		add_filter( 'submenu_file', [ $this, 'fix_taxonomy_submenu_file' ] );
	}

	public function register_menus(): void {
		// Users without edit_posts (the song editor) have no group menu: their types and lists are menus of their own.
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		add_menu_page(
			__( 'Track Manager', 'track-manager' ),
			__( 'Track Manager', 'track-manager' ),
			'tm_access',
			self::MENU_SLUG,
			'',
			'dashicons-album',
			20
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Müzik Etiketleri', 'track-manager' ),
			__( 'Müzik Etiketleri', 'track-manager' ),
			'manage_tm_lists',
			'edit-tags.php?taxonomy=tm_tag&post_type=tm_track'
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Çizerler', 'track-manager' ),
			__( 'Çizerler', 'track-manager' ),
			'manage_tm_lists',
			'edit-tags.php?taxonomy=tm_illustrator&post_type=tm_track'
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Track Manager Ayarları', 'track-manager' ),
			__( 'Ayarlar', 'track-manager' ),
			'manage_options',
			self::SETTINGS_SLUG,
			[ $this, 'render_settings_page' ]
		);
	}

	private const TAXONOMIES = [ 'tm_tag', 'tm_illustrator' ];

	public function fix_taxonomy_parent_menu( string $parent_file ): string {
		global $current_screen;
		if ( $current_screen && in_array( $current_screen->taxonomy, self::TAXONOMIES, true ) ) {
			return self::MENU_SLUG;
		}
		return $parent_file;
	}

	public function fix_taxonomy_submenu_file( ?string $submenu_file ): ?string {
		global $current_screen;
		if ( $current_screen && in_array( $current_screen->taxonomy, self::TAXONOMIES, true ) ) {
			return 'edit-tags.php?taxonomy=' . $current_screen->taxonomy . '&post_type=tm_track';
		}
		return $submenu_file;
	}

	public function register_settings(): void {
		register_setting(
			'tm_settings_group',
			self::OPTION_KEY,
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize_settings' ],
			]
		);
	}

	public function sanitize_settings( mixed $input ): array {
		$data = is_array( $input ) ? $input : [];

		return [
			'default_hero_bg'         => sanitize_hex_color( $data['default_hero_bg'] ?? '' ) ?: '#b9b74a',
			'accent_color'            => sanitize_hex_color( $data['accent_color'] ?? '' ) ?: '#C84B31',
			'surface_cream'           => sanitize_hex_color( $data['surface_cream'] ?? '' ) ?: '#FDFDF2',
			'surface_peach'           => sanitize_hex_color( $data['surface_peach'] ?? '' ) ?: '#F4DFB8',
			'default_materials_title' => sanitize_text_field( $data['default_materials_title'] ?? '' ) ?: __( 'Öğretmenler İçin', 'track-manager' ),
			'default_books_all_url'   => esc_url_raw( $data['default_books_all_url'] ?? '' ),
			'default_book_buy_url'    => esc_url_raw( $data['default_book_buy_url'] ?? '' ),
			'default_games_all_url'   => esc_url_raw( $data['default_games_all_url'] ?? '' ),
			'default_tracks_all_url'  => esc_url_raw( $data['default_tracks_all_url'] ?? '' ),
			'default_activities_url'  => esc_url_raw( $data['default_activities_url'] ?? '' ),
			'default_rhythm_url'      => esc_url_raw( $data['default_rhythm_url'] ?? '' ),
			'default_piano_url'       => esc_url_raw( $data['default_piano_url'] ?? '' ),
			'default_melodica_url'    => esc_url_raw( $data['default_melodica_url'] ?? '' ),
			'default_karaoke_url'     => esc_url_raw( $data['default_karaoke_url'] ?? '' ),
			'show_feedback_default'   => ! empty( $data['show_feedback_default'] ) ? 1 : 0,
			'default_book_desc'       => sanitize_textarea_field( $data['default_book_desc'] ?? '' ),
			'page_template'           => 'theme' === ( $data['page_template'] ?? '' ) ? 'theme' : 'plugin',
			// Kept when the form did not send the table.
			'permissions'             => isset( $data['permissions'] )
				? Permissions::sanitize( $data['permissions'] )
				: ( self::get_settings()['permissions'] ?? [] ),
			'delete_content_on_uninstall' => ! empty( $data['delete_content_on_uninstall'] ) ? 1 : 0,
		];
	}

	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = self::get_settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Track Manager — Genel Ayarlar', 'track-manager' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Şarkı, Albüm ve Turne sayfaları için varsayılan renkleri, bölüm başlıklarını ve ortak arşiv buton linklerini buradan tanımlayabilirsiniz.', 'track-manager' ); ?></p>
			<?php Updater::render_box(); ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'tm_settings_group' ); ?>

				<h2><?php esc_html_e( 'Görünüm & Renk Paleti', 'track-manager' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="tm_default_hero_bg"><?php esc_html_e( 'Varsayılan Başlık (Hero) Arka Plan Rengi', 'track-manager' ); ?></label></th>
						<td>
							<input type="color" id="tm_default_hero_bg" name="tm_settings[default_hero_bg]" value="<?php echo esc_attr( $settings['default_hero_bg'] ); ?>">
							<p class="description"><?php esc_html_e( 'Yeni oluşturulan şarkı, albüm ve turnelerde özel renk seçilmezse kullanılacak başlık kutusu rengi.', 'track-manager' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_accent_color"><?php esc_html_e( 'Vurgu & Buton Rengi (Accent)', 'track-manager' ); ?></label></th>
						<td>
							<input type="color" id="tm_accent_color" name="tm_settings[accent_color]" value="<?php echo esc_attr( $settings['accent_color'] ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_surface_cream"><?php esc_html_e( 'Albüm/Turne Kart Rengi (Krem)', 'track-manager' ); ?></label></th>
						<td>
							<input type="color" id="tm_surface_cream" name="tm_settings[surface_cream]" value="<?php echo esc_attr( $settings['surface_cream'] ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_surface_peach"><?php esc_html_e( 'Albüm/Turne İkincil Rengi (Şeftali)', 'track-manager' ); ?></label></th>
						<td>
							<input type="color" id="tm_surface_peach" name="tm_settings[surface_peach]" value="<?php echo esc_attr( $settings['surface_peach'] ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_default_materials_title"><?php esc_html_e( 'Varsayılan Ek Materyaller Bölüm Başlığı', 'track-manager' ); ?></label></th>
						<td>
							<input type="text" id="tm_default_materials_title" name="tm_settings[default_materials_title]" value="<?php echo esc_attr( $settings['default_materials_title'] ); ?>" class="regular-text">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Görüş Bildirim Formu', 'track-manager' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="tm_settings[show_feedback_default]" value="1" <?php checked( 1, (int) $settings['show_feedback_default'] ); ?>>
								<?php esc_html_e( 'Şarkı sayfalarında alt kısımdaki "Görüşlerinizi Bize İletin" formunu varsayılan olarak göster', 'track-manager' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<hr>
				<h2><?php esc_html_e( 'Varsayılan Arşiv Buton Bağlantıları (Opsiyonel)', 'track-manager' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Buraya girilen URL\'ler her şarkı sayfasındaki "Tüm Kitaplar", "Tüm Oyunlar", "Tüm Piyano Notaları" vb. butonlara otomatik atanır. Boş bırakılanlar şarkı bazında doldurulabilir.', 'track-manager' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="tm_default_tracks_all_url"><?php esc_html_e( 'Tüm Şarkılar URL', 'track-manager' ); ?></label></th>
						<td><input type="url" id="tm_default_tracks_all_url" name="tm_settings[default_tracks_all_url]" value="<?php echo esc_attr( $settings['default_tracks_all_url'] ); ?>" class="regular-text" placeholder="https://subadapcocuk.org/tumsarkilar">
							<p class="description"><?php esc_html_e( 'Şarkı Kataloğu bloğunu koyduğunuz sayfanın adresini girerseniz şarkılardaki etiketler de o sayfaya filtreli gider.', 'track-manager' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_default_books_all_url"><?php esc_html_e( 'Tüm Kitaplar URL', 'track-manager' ); ?></label></th>
						<td><input type="url" id="tm_default_books_all_url" name="tm_settings[default_books_all_url]" value="<?php echo esc_attr( $settings['default_books_all_url'] ); ?>" class="regular-text" placeholder="https://subadapcocuk.org/tumkitaplar"></td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_default_book_buy_url"><?php esc_html_e( 'Kitabı Satın Al URL', 'track-manager' ); ?></label></th>
						<td><input type="url" id="tm_default_book_buy_url" name="tm_settings[default_book_buy_url]" value="<?php echo esc_attr( $settings['default_book_buy_url'] ); ?>" class="regular-text" placeholder="https://subadapcocuk.org/kitap-satin-al">
							<p class="description"><?php esc_html_e( '"Kitabı Satın Al" ve "Tüm Kitaplar" düğmeleri tüm şarkı sayfalarında aynıdır.', 'track-manager' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_default_games_all_url"><?php esc_html_e( 'Tüm Oyunlar URL', 'track-manager' ); ?></label></th>
						<td><input type="url" id="tm_default_games_all_url" name="tm_settings[default_games_all_url]" value="<?php echo esc_attr( $settings['default_games_all_url'] ); ?>" class="regular-text" placeholder="https://subadapcocuk.org/tumoyunlar"></td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_default_activities_url"><?php esc_html_e( 'Tüm Etkinlikler URL', 'track-manager' ); ?></label></th>
						<td><input type="url" id="tm_default_activities_url" name="tm_settings[default_activities_url]" value="<?php echo esc_attr( $settings['default_activities_url'] ); ?>" class="regular-text" placeholder="https://subadapcocuk.org/tumetkinlikler"></td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_default_rhythm_url"><?php esc_html_e( 'Tüm Ritmik Eşlik Videoları URL', 'track-manager' ); ?></label></th>
						<td><input type="url" id="tm_default_rhythm_url" name="tm_settings[default_rhythm_url]" value="<?php echo esc_attr( $settings['default_rhythm_url'] ); ?>" class="regular-text" placeholder="https://subadapcocuk.org/ritmik-eslik-videolari"></td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_default_piano_url"><?php esc_html_e( 'Tüm Piyano Notaları URL', 'track-manager' ); ?></label></th>
						<td><input type="url" id="tm_default_piano_url" name="tm_settings[default_piano_url]" value="<?php echo esc_attr( $settings['default_piano_url'] ); ?>" class="regular-text" placeholder="https://subadapcocuk.org/piyano-notalari"></td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_default_melodica_url"><?php esc_html_e( 'Tüm Melodika & Flüt Notaları URL', 'track-manager' ); ?></label></th>
						<td><input type="url" id="tm_default_melodica_url" name="tm_settings[default_melodica_url]" value="<?php echo esc_attr( $settings['default_melodica_url'] ); ?>" class="regular-text" placeholder="https://subadapcocuk.org/melodika-flut-notalari"></td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_default_karaoke_url"><?php esc_html_e( 'Tüm Karaoke Altyapıları URL', 'track-manager' ); ?></label></th>
						<td><input type="url" id="tm_default_karaoke_url" name="tm_settings[default_karaoke_url]" value="<?php echo esc_attr( $settings['default_karaoke_url'] ); ?>" class="regular-text" placeholder="https://subadapcocuk.org/karaoke-altyapilar"></td>
					</tr>
				</table>

				<hr>
				<h2><?php esc_html_e( 'Sayfa ve Veri', 'track-manager' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="tm_default_book_desc"><?php esc_html_e( 'Varsayılan Hikaye Kitabı Açıklaması', 'track-manager' ); ?></label></th>
						<td><textarea id="tm_default_book_desc" name="tm_settings[default_book_desc]" rows="3" class="large-text"><?php echo esc_textarea( $settings['default_book_desc'] ); ?></textarea></td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_page_template"><?php esc_html_e( 'Şarkı, Albüm ve Turne Sayfa Şablonu', 'track-manager' ); ?></label></th>
						<td>
							<select id="tm_page_template" name="tm_settings[page_template]">
								<option value="plugin" <?php selected( 'plugin', $settings['page_template'] ); ?>><?php esc_html_e( 'Sade (tema başlığı, yazar ve tarih görünmez)', 'track-manager' ); ?></option>
								<option value="theme" <?php selected( 'theme', $settings['page_template'] ); ?>><?php esc_html_e( 'Temanın şablonu', 'track-manager' ); ?></option>
							</select>
						
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Eklenti Silinirken', 'track-manager' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="tm_settings[delete_content_on_uninstall]" value="1" <?php checked( 1, (int) $settings['delete_content_on_uninstall'] ); ?>>
								<?php esc_html_e( 'Tüm şarkı, albüm, turne, görüş ve ayarları kalıcı olarak sil', 'track-manager' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Kapalıyken (varsayılan) eklenti silinse bile içerik korunur.', 'track-manager' ); ?></p>
						</td>
					</tr>
				</table>

				<hr>
				<?php Permissions::render_table(); ?>

				<?php submit_button( __( 'Ayarları Kaydet', 'track-manager' ) ); ?>
			</form>
		</div>
		<?php
	}
}

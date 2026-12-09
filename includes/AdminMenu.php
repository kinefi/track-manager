<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final readonly class AdminMenu {
	public const MENU_SLUG = 'track-manager';
	public const OPTION_KEY = 'tm_settings';

	public static function get_settings(): array {
		$defaults = [
			'default_hero_bg'         => '#b9b74a',
			'accent_color'            => '#C84B31',
			'surface_cream'           => '#FDFDF2',
			'surface_peach'           => '#F4DFB8',
			'default_materials_title' => __( 'Öğretmenler İçin', 'track-manager' ),
			'show_feedback_default'   => 1,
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
		add_menu_page(
			__( 'Track Manager', 'track-manager' ),
			__( 'Track Manager', 'track-manager' ),
			'edit_posts',
			self::MENU_SLUG,
			'',
			'dashicons-album',
			20
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Müzik Etiketleri', 'track-manager' ),
			__( 'Müzik Etiketleri', 'track-manager' ),
			'manage_categories',
			'edit-tags.php?taxonomy=tm_tag&post_type=tm_track'
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Track Manager Ayarları', 'track-manager' ),
			__( 'Ayarlar', 'track-manager' ),
			'manage_options',
			'tm-settings',
			[ $this, 'render_settings_page' ]
		);
	}

	public function fix_taxonomy_parent_menu( string $parent_file ): string {
		global $current_screen;
		if ( $current_screen && 'tm_tag' === $current_screen->taxonomy ) {
			return self::MENU_SLUG;
		}
		return $parent_file;
	}

	public function fix_taxonomy_submenu_file( ?string $submenu_file ): ?string {
		global $current_screen;
		if ( $current_screen && 'tm_tag' === $current_screen->taxonomy ) {
			return 'edit-tags.php?taxonomy=tm_tag&post_type=tm_track';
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
			'show_feedback_default'   => ! empty( $data['show_feedback_default'] ) ? 1 : 0,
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
			<p class="description"><?php esc_html_e( 'Şarkı, Albüm ve Turne kartları için varsayılan renkleri ve bölüm başlıklarını buradan özelleştirebilirsiniz.', 'track-manager' ); ?></p>

			<form method="post" action="options.php">
				<?php settings_fields( 'tm_settings_group' ); ?>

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
						<th scope="row"><label for="tm_surface_cream"><?php esc_html_e( 'Ana Kart Arka Plan Rengi (Krem)', 'track-manager' ); ?></label></th>
						<td>
							<input type="color" id="tm_surface_cream" name="tm_settings[surface_cream]" value="<?php echo esc_attr( $settings['surface_cream'] ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_surface_peach"><?php esc_html_e( 'İkincil Kart / Akordeon Rengi (Şeftali)', 'track-manager' ); ?></label></th>
						<td>
							<input type="color" id="tm_surface_peach" name="tm_settings[surface_peach]" value="<?php echo esc_attr( $settings['surface_peach'] ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="tm_default_materials_title"><?php esc_html_e( 'Varsayılan Ek Materyaller Bölüm Başlığı', 'track-manager' ); ?></label></th>
						<td>
							<input type="text" id="tm_default_materials_title" name="tm_settings[default_materials_title]" value="<?php echo esc_attr( $settings['default_materials_title'] ); ?>" class="regular-text">
							<p class="description"><?php esc_html_e( 'Örn: "Öğretmenler İçin", "Notalar & Eğitim Materyalleri" veya "Sahne & Basın Dosyaları".', 'track-manager' ); ?></p>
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

				<?php submit_button( __( 'Ayarları Kaydet', 'track-manager' ) ); ?>
			</form>
		</div>
		<?php
	}
}

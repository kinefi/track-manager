<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final readonly class MetaBoxes {
	public function register(): void {
		add_action( 'add_meta_boxes', [ $this, 'add_boxes' ] );
		add_action( 'save_post', [ $this, 'save_meta' ], 10, 2 );
	}

	public function add_boxes(): void {
		add_meta_box(
			'tm_track_details',
			__( 'Şarkı Bilgileri, Sözler & Materyaller', 'track-manager' ),
			[ $this, 'render_track_box' ],
			'tm_track',
			'normal',
			'high'
		);

		add_meta_box(
			'tm_album_details',
			__( 'Albüm Bilgileri & Bağlantılar', 'track-manager' ),
			[ $this, 'render_album_box' ],
			'tm_album',
			'normal',
			'high'
		);

		add_meta_box(
			'tm_tour_details',
			__( 'Turne Bilgileri, Duraklar & Repertuvar', 'track-manager' ),
			[ $this, 'render_tour_box' ],
			'tm_tour',
			'normal',
			'high'
		);
	}

	public function render_track_box( \WP_Post $post ): void {
		wp_nonce_field( 'tm_save_meta', 'tm_meta_nonce' );
		$settings = AdminMenu::get_settings();

		$album_ids       = (array) get_post_meta( $post->ID, '_tm_album_ids', true );
		$tour_ids        = (array) get_post_meta( $post->ID, '_tm_tour_ids', true );
		$hero_bg         = (string) get_post_meta( $post->ID, '_tm_hero_bg', true ) ?: $settings['default_hero_bg'];
		$duration        = (string) get_post_meta( $post->ID, '_tm_duration', true );
		$audio_url       = (string) get_post_meta( $post->ID, '_tm_audio_url', true );
		$subtitle        = (string) get_post_meta( $post->ID, '_tm_subtitle', true );
		$lyrics_chords   = (string) get_post_meta( $post->ID, '_tm_lyrics_chords', true );
		$plain_lyrics    = (string) get_post_meta( $post->ID, '_tm_plain_lyrics', true );
		$videos          = (array) get_post_meta( $post->ID, '_tm_videos', true );
		$book_title      = (string) get_post_meta( $post->ID, '_tm_book_title', true ) ?: __( 'Hikaye kitabı', 'track-manager' );
		$book_desc       = (string) get_post_meta( $post->ID, '_tm_book_desc', true );
		$book_embed      = (string) get_post_meta( $post->ID, '_tm_book_embed', true );
		$book_pdf        = (string) get_post_meta( $post->ID, '_tm_book_pdf', true );
		$book_buy        = (string) get_post_meta( $post->ID, '_tm_book_buy', true );
		$book_all        = (string) get_post_meta( $post->ID, '_tm_book_all', true );
		$materials_title = (string) get_post_meta( $post->ID, '_tm_materials_title', true ) ?: $settings['default_materials_title'];
		$materials       = (array) get_post_meta( $post->ID, '_tm_materials', true );
		$game_title      = (string) get_post_meta( $post->ID, '_tm_game_title', true ) ?: __( 'Etkileşimli Oyun', 'track-manager' );
		$game_embed      = (string) get_post_meta( $post->ID, '_tm_game_embed', true );
		$game_all        = (string) get_post_meta( $post->ID, '_tm_game_all', true );
		$streaming       = (array) get_post_meta( $post->ID, '_tm_streaming', true );

		$albums = get_posts( [ 'post_type' => 'tm_album', 'numberposts' => -1, 'post_status' => 'any' ] );
		$tours  = get_posts( [ 'post_type' => 'tm_tour', 'numberposts' => -1, 'post_status' => 'any' ] );
		?>
		<div class="tm-meta-wrap">
			<h3><?php esc_html_e( '1. Temel Bilgiler & İlişkiler', 'track-manager' ); ?></h3>
			<div class="tm-grid-2">
				<p>
					<label><strong><?php esc_html_e( 'Bağlı Olduğu Albümler', 'track-manager' ); ?></strong></label><br>
					<select name="tm_album_ids[]" multiple style="width:100%;min-height:90px;">
						<?php foreach ( $albums as $album ) : ?>
							<option value="<?php echo esc_attr( (string) $album->ID ); ?>" <?php selected( in_array( $album->ID, array_map( 'intval', $album_ids ), true ) ); ?>>
								<?php echo esc_html( $album->post_title ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Yer Aldığı Turneler', 'track-manager' ); ?></strong></label><br>
					<select name="tm_tour_ids[]" multiple style="width:100%;min-height:90px;">
						<?php foreach ( $tours as $tour ) : ?>
							<option value="<?php echo esc_attr( (string) $tour->ID ); ?>" <?php selected( in_array( $tour->ID, array_map( 'intval', $tour_ids ), true ) ); ?>>
								<?php echo esc_html( $tour->post_title ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</p>
			</div>

			<div class="tm-grid-3">
				<p>
					<label><strong><?php esc_html_e( 'Başlık Arka Plan Rengi', 'track-manager' ); ?></strong></label><br>
					<input type="color" name="tm_hero_bg" value="<?php echo esc_attr( $hero_bg ); ?>">
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Şarkı Süresi (Örn: 02:45)', 'track-manager' ); ?></strong></label><br>
					<input type="text" name="tm_duration" value="<?php echo esc_attr( $duration ); ?>" class="regular-text">
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Ana Ses Dosyası (MP3)', 'track-manager' ); ?></strong></label><br>
					<input type="url" name="tm_audio_url" value="<?php echo esc_attr( $audio_url ); ?>" class="regular-text tm-media-input">
					<button type="button" class="button tm-upload-btn"><?php esc_html_e( 'MP3 Seç', 'track-manager' ); ?></button>
				</p>
			</div>

			<p>
				<label><strong><?php esc_html_e( 'Şarkı Hikayesi / Kısa Açıklama', 'track-manager' ); ?></strong></label><br>
				<textarea name="tm_subtitle" rows="3" style="width:100%;"><?php echo esc_textarea( $subtitle ); ?></textarea>
			</p>

			<?php $this->render_streaming_fields( $streaming ); ?>

			<hr>
			<h3><?php esc_html_e( '2. Şarkı Sözleri & Akorlar', 'track-manager' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Akorlu metinde kelimenin başına köşeli parantezle akor yazın: [C]Uç uç uçurtma / [Am]Gel [F]bakalım. Düz sözler alanını boş bırakırsanız akorlar otomatik temizlenerek oluşturulur.', 'track-manager' ); ?></p>
			<div class="tm-grid-2">
				<p>
					<label><strong><?php esc_html_e( 'Söz + Akor (ChordPro Formatı)', 'track-manager' ); ?></strong></label><br>
					<textarea name="tm_lyrics_chords" rows="12" style="width:100%;font-family:monospace;"><?php echo esc_textarea( $lyrics_chords ); ?></textarea>
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Düz Şarkı Sözleri (Opsiyonel)', 'track-manager' ); ?></strong></label><br>
					<textarea name="tm_plain_lyrics" rows="12" style="width:100%;"><?php echo esc_textarea( $plain_lyrics ); ?></textarea>
				</p>
			</div>

			<hr>
			<?php $this->render_videos_repeater( $videos ); ?>

			<hr>
			<h3><?php esc_html_e( '4. Hikaye Kitabı / Dijital Kitapçık (Opsiyonel)', 'track-manager' ); ?></h3>
			<div class="tm-grid-2">
				<p>
					<label><strong><?php esc_html_e( 'Bölüm Başlığı', 'track-manager' ); ?></strong></label><br>
					<input type="text" name="tm_book_title" value="<?php echo esc_attr( $book_title ); ?>" class="regular-text">
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Canva / Flipbook Embed URL', 'track-manager' ); ?></strong></label><br>
					<input type="url" name="tm_book_embed" value="<?php echo esc_attr( $book_embed ); ?>" class="regular-text">
				</p>
			</div>
			<p>
				<label><strong><?php esc_html_e( 'Açıklama Metni', 'track-manager' ); ?></strong></label><br>
				<textarea name="tm_book_desc" rows="2" style="width:100%;"><?php echo esc_textarea( $book_desc ); ?></textarea>
			</p>
			<div class="tm-grid-3">
				<p>
					<label><strong><?php esc_html_e( 'İndir (PDF) URL', 'track-manager' ); ?></strong></label><br>
					<input type="url" name="tm_book_pdf" value="<?php echo esc_attr( $book_pdf ); ?>" class="regular-text tm-media-input">
					<button type="button" class="button tm-upload-btn"><?php esc_html_e( 'PDF Seç', 'track-manager' ); ?></button>
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Satın Al / Edin URL', 'track-manager' ); ?></strong></label><br>
					<input type="url" name="tm_book_buy" value="<?php echo esc_attr( $book_buy ); ?>" class="regular-text">
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Tüm Kitaplar URL', 'track-manager' ); ?></strong></label><br>
					<input type="url" name="tm_book_all" value="<?php echo esc_attr( $book_all ); ?>" class="regular-text">
				</p>
			</div>

			<hr>
			<h3><?php esc_html_e( '5. Açılır Ek Materyaller (Notalar, Etkinlikler, Altyapılar)', 'track-manager' ); ?></h3>
			<p>
				<label><strong><?php esc_html_e( 'Bölüm Başlığı (Örn: Öğretmenler İçin / Notalar & Materyaller)', 'track-manager' ); ?></strong></label><br>
				<input type="text" name="tm_materials_title" value="<?php echo esc_attr( $materials_title ); ?>" class="regular-text">
			</p>
			<div id="tm-materials-list">
				<?php
				if ( empty( $materials ) ) {
					$materials = [ [] ];
				}
				foreach ( $materials as $idx => $mat ) :
					$type = $mat['type'] ?? 'pdf';
					?>
					<div class="tm-repeater-row">
						<div class="tm-grid-3">
							<p>
								<label><?php esc_html_e( 'İkon (Emoji)', 'track-manager' ); ?></label><br>
								<input type="text" name="tm_materials[<?php echo (int) $idx; ?>][icon]" value="<?php echo esc_attr( $mat['icon'] ?? '📄' ); ?>" style="width:70px;">
							</p>
							<p>
								<label><?php esc_html_e( 'Akordeon Başlığı', 'track-manager' ); ?></label><br>
								<input type="text" name="tm_materials[<?php echo (int) $idx; ?>][title]" value="<?php echo esc_attr( $mat['title'] ?? '' ); ?>" class="regular-text">
							</p>
							<p>
								<label><?php esc_html_e( 'İçerik Türü', 'track-manager' ); ?></label><br>
								<select name="tm_materials[<?php echo (int) $idx; ?>][type]">
									<option value="pdf" <?php selected( $type, 'pdf' ); ?>><?php esc_html_e( 'PDF Görüntüleyici (A4)', 'track-manager' ); ?></option>
									<option value="image" <?php selected( $type, 'image' ); ?>><?php esc_html_e( 'Nota Görseli (A4 JPG/PNG)', 'track-manager' ); ?></option>
									<option value="youtube" <?php selected( $type, 'youtube' ); ?>><?php esc_html_e( 'YouTube Videosu', 'track-manager' ); ?></option>
									<option value="audio" <?php selected( $type, 'audio' ); ?>><?php esc_html_e( 'Ses / Altyapı (MP3)', 'track-manager' ); ?></option>
								</select>
							</p>
						</div>
						<p>
							<label><?php esc_html_e( 'Kısa Açıklama', 'track-manager' ); ?></label><br>
							<input type="text" name="tm_materials[<?php echo (int) $idx; ?>][desc]" value="<?php echo esc_attr( $mat['desc'] ?? '' ); ?>" style="width:100%;">
						</p>
						<div class="tm-grid-3">
							<p>
								<label><?php esc_html_e( 'Dosya URL veya YouTube ID', 'track-manager' ); ?></label><br>
								<input type="text" name="tm_materials[<?php echo (int) $idx; ?>][url]" value="<?php echo esc_attr( $mat['url'] ?? '' ); ?>" class="regular-text tm-media-input">
								<button type="button" class="button tm-upload-btn"><?php esc_html_e( 'Dosya Seç', 'track-manager' ); ?></button>
							</p>
							<p>
								<label><?php esc_html_e( 'Ana Buton Metni', 'track-manager' ); ?></label><br>
								<input type="text" name="tm_materials[<?php echo (int) $idx; ?>][btn_label]" value="<?php echo esc_attr( $mat['btn_label'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Tam Ekran Aç / İndir', 'track-manager' ); ?>">
							</p>
							<p>
								<label><?php esc_html_e( 'Arşiv Linki & Metni (Opsiyonel)', 'track-manager' ); ?></label><br>
								<input type="url" name="tm_materials[<?php echo (int) $idx; ?>][archive_url]" value="<?php echo esc_attr( $mat['archive_url'] ?? '' ); ?>" placeholder="https://...">
								<input type="text" name="tm_materials[<?php echo (int) $idx; ?>][archive_label]" value="<?php echo esc_attr( $mat['archive_label'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Tüm Notalar', 'track-manager' ); ?>">
							</p>
						</div>
						<button type="button" class="button tm-remove-row"><?php esc_html_e( 'Materyali Kaldır', 'track-manager' ); ?></button>
					</div>
				<?php endforeach; ?>
			</div>
			<button type="button" class="button button-secondary" id="tm-add-material"><?php esc_html_e( '+ Yeni Materyal Ekle', 'track-manager' ); ?></button>

			<hr>
			<h3><?php esc_html_e( '6. Etkileşimli Oyun / Uygulama (Opsiyonel)', 'track-manager' ); ?></h3>
			<div class="tm-grid-3">
				<p>
					<label><strong><?php esc_html_e( 'Bölüm Başlığı', 'track-manager' ); ?></strong></label><br>
					<input type="text" name="tm_game_title" value="<?php echo esc_attr( $game_title ); ?>" class="regular-text">
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Oyun Iframe URL', 'track-manager' ); ?></strong></label><br>
					<input type="url" name="tm_game_embed" value="<?php echo esc_attr( $game_embed ); ?>" class="regular-text">
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Tüm Oyunlar Linki', 'track-manager' ); ?></strong></label><br>
					<input type="url" name="tm_game_all" value="<?php echo esc_attr( $game_all ); ?>" class="regular-text">
				</p>
			</div>
		</div>
		<?php
	}

	public function render_album_box( \WP_Post $post ): void {
		wp_nonce_field( 'tm_save_meta', 'tm_meta_nonce' );
		$settings = AdminMenu::get_settings();

		$hero_bg      = (string) get_post_meta( $post->ID, '_tm_hero_bg', true ) ?: $settings['default_hero_bg'];
		$release_year = (string) get_post_meta( $post->ID, '_tm_release_year', true );
		$record_label = (string) get_post_meta( $post->ID, '_tm_record_label', true );
		$subtitle     = (string) get_post_meta( $post->ID, '_tm_subtitle', true );
		$streaming    = (array) get_post_meta( $post->ID, '_tm_streaming', true );
		$videos       = (array) get_post_meta( $post->ID, '_tm_videos', true );
		$book_title   = (string) get_post_meta( $post->ID, '_tm_book_title', true ) ?: __( 'Albüm Kitapçığı', 'track-manager' );
		$book_desc    = (string) get_post_meta( $post->ID, '_tm_book_desc', true );
		$book_embed   = (string) get_post_meta( $post->ID, '_tm_book_embed', true );
		$book_pdf     = (string) get_post_meta( $post->ID, '_tm_book_pdf', true );
		?>
		<div class="tm-meta-wrap">
			<h3><?php esc_html_e( 'Albüm Detayları', 'track-manager' ); ?></h3>
			<div class="tm-grid-3">
				<p>
					<label><strong><?php esc_html_e( 'Başlık Arka Plan Rengi', 'track-manager' ); ?></strong></label><br>
					<input type="color" name="tm_hero_bg" value="<?php echo esc_attr( $hero_bg ); ?>">
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Çıkış Yılı / Tarihi', 'track-manager' ); ?></strong></label><br>
					<input type="text" name="tm_release_year" value="<?php echo esc_attr( $release_year ); ?>" placeholder="2026">
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Yapım / Plak Şirketi', 'track-manager' ); ?></strong></label><br>
					<input type="text" name="tm_record_label" value="<?php echo esc_attr( $record_label ); ?>">
				</p>
			</div>
			<p>
				<label><strong><?php esc_html_e( 'Albüm Hikayesi / Açıklaması', 'track-manager' ); ?></strong></label><br>
				<textarea name="tm_subtitle" rows="4" style="width:100%;"><?php echo esc_textarea( $subtitle ); ?></textarea>
			</p>
			<p class="description"><?php esc_html_e( 'Not: Bu albüme ait şarkılar, Şarkılar bölümünden bu albüm seçildiğinde otomatik olarak sıralı listelenir. Sıralamayı şarkı düzenleme ekranındaki "Sıra" (menu_order) alanından belirleyebilirsiniz.', 'track-manager' ); ?></p>

			<?php $this->render_streaming_fields( $streaming ); ?>
			<hr>
			<?php $this->render_videos_repeater( $videos ); ?>
			<hr>
			<h3><?php esc_html_e( 'Albüm Kitapçığı / Ek PDF (Opsiyonel)', 'track-manager' ); ?></h3>
			<div class="tm-grid-3">
				<p>
					<label><strong><?php esc_html_e( 'Bölüm Başlığı', 'track-manager' ); ?></strong></label><br>
					<input type="text" name="tm_book_title" value="<?php echo esc_attr( $book_title ); ?>">
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Embed URL (Canva vb.)', 'track-manager' ); ?></strong></label><br>
					<input type="url" name="tm_book_embed" value="<?php echo esc_attr( $book_embed ); ?>">
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Kitapçık PDF URL', 'track-manager' ); ?></strong></label><br>
					<input type="url" name="tm_book_pdf" value="<?php echo esc_attr( $book_pdf ); ?>" class="tm-media-input">
					<button type="button" class="button tm-upload-btn"><?php esc_html_e( 'PDF Seç', 'track-manager' ); ?></button>
				</p>
			</div>
			<p>
				<label><strong><?php esc_html_e( 'Kitapçık Açıklaması', 'track-manager' ); ?></strong></label><br>
				<textarea name="tm_book_desc" rows="2" style="width:100%;"><?php echo esc_textarea( $book_desc ); ?></textarea>
			</p>
		</div>
		<?php
	}

	public function render_tour_box( \WP_Post $post ): void {
		wp_nonce_field( 'tm_save_meta', 'tm_meta_nonce' );
		$settings = AdminMenu::get_settings();

		$hero_bg    = (string) get_post_meta( $post->ID, '_tm_hero_bg', true ) ?: $settings['default_hero_bg'];
		$date_range = (string) get_post_meta( $post->ID, '_tm_tour_dates_label', true );
		$subtitle   = (string) get_post_meta( $post->ID, '_tm_subtitle', true );
		$stops      = (array) get_post_meta( $post->ID, '_tm_tour_stops', true );
		$videos     = (array) get_post_meta( $post->ID, '_tm_videos', true );
		?>
		<div class="tm-meta-wrap">
			<h3><?php esc_html_e( 'Turne Detayları', 'track-manager' ); ?></h3>
			<div class="tm-grid-2">
				<p>
					<label><strong><?php esc_html_e( 'Başlık Arka Plan Rengi', 'track-manager' ); ?></strong></label><br>
					<input type="color" name="tm_hero_bg" value="<?php echo esc_attr( $hero_bg ); ?>">
				</p>
				<p>
					<label><strong><?php esc_html_e( 'Turne Tarih Aralığı (Örn: Ekim – Aralık 2026)', 'track-manager' ); ?></strong></label><br>
					<input type="text" name="tm_tour_dates_label" value="<?php echo esc_attr( $date_range ); ?>" class="regular-text">
				</p>
			</div>
			<p>
				<label><strong><?php esc_html_e( 'Turne Konsepti / Açıklaması', 'track-manager' ); ?></strong></label><br>
				<textarea name="tm_subtitle" rows="4" style="width:100%;"><?php echo esc_textarea( $subtitle ); ?></textarea>
			</p>

			<hr>
			<h3><?php esc_html_e( 'Turne Durakları & Konser Takvimi', 'track-manager' ); ?></h3>
			<div id="tm-stops-list">
				<?php
				if ( empty( $stops ) ) {
					$stops = [ [] ];
				}
				foreach ( $stops as $idx => $stop ) :
					?>
					<div class="tm-repeater-row">
						<div class="tm-grid-4">
							<p>
								<label><?php esc_html_e( 'Tarih / Saat', 'track-manager' ); ?></label><br>
								<input type="text" name="tm_tour_stops[<?php echo (int) $idx; ?>][date]" value="<?php echo esc_attr( $stop['date'] ?? '' ); ?>" placeholder="15 Kasım 2026 - 14:00">
							</p>
							<p>
								<label><?php esc_html_e( 'Şehir', 'track-manager' ); ?></label><br>
								<input type="text" name="tm_tour_stops[<?php echo (int) $idx; ?>][city]" value="<?php echo esc_attr( $stop['city'] ?? '' ); ?>" placeholder="İzmir">
							</p>
							<p>
								<label><?php esc_html_e( 'Mekan / Sahne', 'track-manager' ); ?></label><br>
								<input type="text" name="tm_tour_stops[<?php echo (int) $idx; ?>][venue]" value="<?php echo esc_attr( $stop['venue'] ?? '' ); ?>" placeholder="İsmet İnönü Sanat Merkezi">
							</p>
							<p>
								<label><?php esc_html_e( 'Bilet / Etkinlik Linki', 'track-manager' ); ?></label><br>
								<input type="url" name="tm_tour_stops[<?php echo (int) $idx; ?>][ticket_url]" value="<?php echo esc_attr( $stop['ticket_url'] ?? '' ); ?>" placeholder="https://...">
							</p>
						</div>
						<button type="button" class="button tm-remove-row"><?php esc_html_e( 'Durağı Kaldır', 'track-manager' ); ?></button>
					</div>
				<?php endforeach; ?>
			</div>
			<button type="button" class="button button-secondary" id="tm-add-stop"><?php esc_html_e( '+ Yeni Turne Durağı Ekle', 'track-manager' ); ?></button>

			<hr>
			<?php $this->render_videos_repeater( $videos ); ?>
		</div>
		<?php
	}

	private function render_streaming_fields( array $streaming ): void {
		$platforms = [
			'spotify'     => 'Spotify',
			'youtube'     => 'YouTube Music',
			'apple_music' => 'Apple Music',
			'bandcamp'    => 'Bandcamp',
			'deezer'      => 'Deezer',
		];
		?>
		<h3><?php esc_html_e( 'Dijital Platform Bağlantıları', 'track-manager' ); ?></h3>
		<div class="tm-grid-3">
			<?php foreach ( $platforms as $key => $label ) : ?>
				<p>
					<label><strong><?php echo esc_html( $label ); ?></strong></label><br>
					<input type="url" name="tm_streaming[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $streaming[ $key ] ?? '' ); ?>" class="regular-text" placeholder="https://...">
				</p>
			<?php endforeach; ?>
		</div>
		<?php
	}

	private function render_videos_repeater( array $videos ): void {
		?>
		<h3><?php esc_html_e( 'Çoklu Video Sekmeleri (Video Klip, Konser, Karaoke vb.)', 'track-manager' ); ?></h3>
		<div id="tm-videos-list">
			<?php
			if ( empty( $videos ) ) {
				$videos = [ [] ];
			}
			foreach ( $videos as $idx => $video ) :
				?>
				<div class="tm-repeater-row">
					<div class="tm-grid-2">
						<p>
							<label><?php esc_html_e( 'Sekme Adı (Örn: Video Klip, Karaoke)', 'track-manager' ); ?></label><br>
							<input type="text" name="tm_videos[<?php echo (int) $idx; ?>][label]" value="<?php echo esc_attr( $video['label'] ?? '' ); ?>" class="regular-text">
						</p>
						<p>
							<label><?php esc_html_e( 'YouTube Video URL veya ID (Örn: p4JRXqkh2dc)', 'track-manager' ); ?></label><br>
							<input type="text" name="tm_videos[<?php echo (int) $idx; ?>][youtube_id]" value="<?php echo esc_attr( $video['youtube_id'] ?? '' ); ?>" class="regular-text">
						</p>
					</div>
					<button type="button" class="button tm-remove-row"><?php esc_html_e( 'Videoyu Kaldır', 'track-manager' ); ?></button>
				</div>
			<?php endforeach; ?>
		</div>
		<button type="button" class="button button-secondary" id="tm-add-video"><?php esc_html_e( '+ Yeni Video Sekmesi Ekle', 'track-manager' ); ?></button>
		<?php
	}

	public function save_meta( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST['tm_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tm_meta_nonce'] ) ), 'tm_save_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$settings = AdminMenu::get_settings();

		if ( isset( $_POST['tm_hero_bg'] ) ) {
			update_post_meta( $post_id, '_tm_hero_bg', sanitize_hex_color( wp_unslash( $_POST['tm_hero_bg'] ) ) ?: $settings['default_hero_bg'] );
		}
		if ( isset( $_POST['tm_subtitle'] ) ) {
			update_post_meta( $post_id, '_tm_subtitle', sanitize_textarea_field( wp_unslash( $_POST['tm_subtitle'] ) ) );
		}

		if ( 'tm_track' === $post->post_type ) {
			$album_ids = isset( $_POST['tm_album_ids'] ) && is_array( $_POST['tm_album_ids'] ) ? array_map( 'absint', $_POST['tm_album_ids'] ) : [];
			$tour_ids  = isset( $_POST['tm_tour_ids'] ) && is_array( $_POST['tm_tour_ids'] ) ? array_map( 'absint', $_POST['tm_tour_ids'] ) : [];
			update_post_meta( $post_id, '_tm_album_ids', $album_ids );
			update_post_meta( $post_id, '_tm_tour_ids', $tour_ids );

			update_post_meta( $post_id, '_tm_duration', sanitize_text_field( wp_unslash( $_POST['tm_duration'] ?? '' ) ) );
			update_post_meta( $post_id, '_tm_audio_url', esc_url_raw( wp_unslash( $_POST['tm_audio_url'] ?? '' ) ) );
			update_post_meta( $post_id, '_tm_lyrics_chords', sanitize_textarea_field( wp_unslash( $_POST['tm_lyrics_chords'] ?? '' ) ) );
			update_post_meta( $post_id, '_tm_plain_lyrics', sanitize_textarea_field( wp_unslash( $_POST['tm_plain_lyrics'] ?? '' ) ) );

			update_post_meta( $post_id, '_tm_materials_title', sanitize_text_field( wp_unslash( $_POST['tm_materials_title'] ?? '' ) ) );
			$raw_materials = isset( $_POST['tm_materials'] ) && is_array( $_POST['tm_materials'] ) ? wp_unslash( $_POST['tm_materials'] ) : [];
			$clean_mats    = [];
			foreach ( $raw_materials as $mat ) {
				if ( empty( $mat['title'] ) && empty( $mat['url'] ) ) {
					continue;
				}
				$clean_mats[] = [
					'icon'          => sanitize_text_field( $mat['icon'] ?? '📄' ),
					'title'         => sanitize_text_field( $mat['title'] ?? '' ),
					'type'          => sanitize_key( $mat['type'] ?? 'pdf' ),
					'desc'          => sanitize_text_field( $mat['desc'] ?? '' ),
					'url'           => sanitize_text_field( $mat['url'] ?? '' ),
					'btn_label'     => sanitize_text_field( $mat['btn_label'] ?? '' ),
					'archive_url'   => esc_url_raw( $mat['archive_url'] ?? '' ),
					'archive_label' => sanitize_text_field( $mat['archive_label'] ?? '' ),
				];
			}
			update_post_meta( $post_id, '_tm_materials', $clean_mats );

			update_post_meta( $post_id, '_tm_game_title', sanitize_text_field( wp_unslash( $_POST['tm_game_title'] ?? '' ) ) );
			update_post_meta( $post_id, '_tm_game_embed', esc_url_raw( wp_unslash( $_POST['tm_game_embed'] ?? '' ) ) );
			update_post_meta( $post_id, '_tm_game_all', esc_url_raw( wp_unslash( $_POST['tm_game_all'] ?? '' ) ) );
		}

		if ( 'tm_album' === $post->post_type ) {
			update_post_meta( $post_id, '_tm_release_year', sanitize_text_field( wp_unslash( $_POST['tm_release_year'] ?? '' ) ) );
			update_post_meta( $post_id, '_tm_record_label', sanitize_text_field( wp_unslash( $_POST['tm_record_label'] ?? '' ) ) );
		}

		if ( in_array( $post->post_type, [ 'tm_track', 'tm_album' ], true ) ) {
			update_post_meta( $post_id, '_tm_book_title', sanitize_text_field( wp_unslash( $_POST['tm_book_title'] ?? '' ) ) );
			update_post_meta( $post_id, '_tm_book_desc', sanitize_textarea_field( wp_unslash( $_POST['tm_book_desc'] ?? '' ) ) );
			update_post_meta( $post_id, '_tm_book_embed', esc_url_raw( wp_unslash( $_POST['tm_book_embed'] ?? '' ) ) );
			update_post_meta( $post_id, '_tm_book_pdf', esc_url_raw( wp_unslash( $_POST['tm_book_pdf'] ?? '' ) ) );
			update_post_meta( $post_id, '_tm_book_buy', esc_url_raw( wp_unslash( $_POST['tm_book_buy'] ?? '' ) ) );
			update_post_meta( $post_id, '_tm_book_all', esc_url_raw( wp_unslash( $_POST['tm_book_all'] ?? '' ) ) );

			$raw_stream   = isset( $_POST['tm_streaming'] ) && is_array( $_POST['tm_streaming'] ) ? wp_unslash( $_POST['tm_streaming'] ) : [];
			$clean_stream = [];
			foreach ( $raw_stream as $k => $url ) {
				if ( ! empty( $url ) ) {
					$clean_stream[ sanitize_key( $k ) ] = esc_url_raw( $url );
				}
			}
			update_post_meta( $post_id, '_tm_streaming', $clean_stream );
		}

		if ( 'tm_tour' === $post->post_type ) {
			update_post_meta( $post_id, '_tm_tour_dates_label', sanitize_text_field( wp_unslash( $_POST['tm_tour_dates_label'] ?? '' ) ) );
			$raw_stops   = isset( $_POST['tm_tour_stops'] ) && is_array( $_POST['tm_tour_stops'] ) ? wp_unslash( $_POST['tm_tour_stops'] ) : [];
			$clean_stops = [];
			foreach ( $raw_stops as $stop ) {
				if ( empty( $stop['date'] ) && empty( $stop['city'] ) && empty( $stop['venue'] ) ) {
					continue;
				}
				$clean_stops[] = [
					'date'       => sanitize_text_field( $stop['date'] ?? '' ),
					'city'       => sanitize_text_field( $stop['city'] ?? '' ),
					'venue'      => sanitize_text_field( $stop['venue'] ?? '' ),
					'ticket_url' => esc_url_raw( $stop['ticket_url'] ?? '' ),
				];
			}
			update_post_meta( $post_id, '_tm_tour_stops', $clean_stops );
		}

		$raw_videos   = isset( $_POST['tm_videos'] ) && is_array( $_POST['tm_videos'] ) ? wp_unslash( $_POST['tm_videos'] ) : [];
		$clean_videos = [];
		foreach ( $raw_videos as $vid ) {
			$yt_id = self::extract_youtube_id( (string) ( $vid['youtube_id'] ?? '' ) );
			if ( '' === $yt_id ) {
				continue;
			}
			$clean_videos[] = [
				'label'      => sanitize_text_field( $vid['label'] ?? __( 'Video', 'track-manager' ) ),
				'youtube_id' => $yt_id,
			];
		}
		update_post_meta( $post_id, '_tm_videos', $clean_videos );
	}

	public static function extract_youtube_id( string $input ): string {
		$trimmed = trim( $input );
		if ( '' === $trimmed ) {
			return '';
		}
		if ( preg_match( '/^[a-zA-Z0-9_-]{11}$/', $trimmed ) ) {
			return $trimmed;
		}
		if ( preg_match( '/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $trimmed, $matches ) ) {
			return $matches[1];
		}
		return sanitize_text_field( $trimmed );
	}
}

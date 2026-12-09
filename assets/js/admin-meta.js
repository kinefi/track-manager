jQuery(function ($) {
  // WordPress Media Uploader
  $(document).on('click', '.tm-upload-btn', function (e) {
    e.preventDefault();
    const button = $(this);
    const input = button.prev('.tm-media-input');
    const frame = wp.media({
      title: (window.tmAdminL10n && tmAdminL10n.selectFile) || 'Dosya Seç',
      button: { text: (window.tmAdminL10n && tmAdminL10n.useFile) || 'Kullan' },
      multiple: false
    });

    frame.on('select', function () {
      const attachment = frame.state().get('selection').first().toJSON();
      input.val(attachment.url);
    });

    frame.open();
  });

  // Remove repeater row
  $(document).on('click', '.tm-remove-row', function () {
    const container = $(this).closest('.tm-repeater-row').parent();
    if (container.children('.tm-repeater-row').length > 1) {
      $(this).closest('.tm-repeater-row').remove();
    } else {
      $(this).closest('.tm-repeater-row').find('input[type="text"], input[type="url"]').val('');
    }
  });

  // Add Video Tab
  $('#tm-add-video').on('click', function () {
    const list = $('#tm-videos-list');
    const idx = list.children('.tm-repeater-row').length;
    const html = `
      <div class="tm-repeater-row">
        <div class="tm-grid-2">
          <p><label>Sekme Adı</label><br><input type="text" name="tm_videos[${idx}][label]" class="regular-text"></p>
          <p><label>YouTube Video URL veya ID</label><br><input type="text" name="tm_videos[${idx}][youtube_id]" class="regular-text"></p>
        </div>
        <button type="button" class="button tm-remove-row">Videoyu Kaldır</button>
      </div>`;
    list.append(html);
  });

  // Add Material Accordion Item
  $('#tm-add-material').on('click', function () {
    const list = $('#tm-materials-list');
    const idx = list.children('.tm-repeater-row').length;
    const html = `
      <div class="tm-repeater-row">
        <div class="tm-grid-3">
          <p><label>İkon (Emoji)</label><br><input type="text" name="tm_materials[${idx}][icon]" value="📄" style="width:70px;"></p>
          <p><label>Akordeon Başlığı</label><br><input type="text" name="tm_materials[${idx}][title]" class="regular-text"></p>
          <p><label>İçerik Türü</label><br>
            <select name="tm_materials[${idx}][type]">
              <option value="pdf">PDF Görüntüleyici (A4)</option>
              <option value="image">Nota Görseli (A4 JPG/PNG)</option>
              <option value="youtube">YouTube Videosu</option>
              <option value="audio">Ses / Altyapı (MP3)</option>
            </select>
          </p>
        </div>
        <p><label>Kısa Açıklama</label><br><input type="text" name="tm_materials[${idx}][desc]" style="width:100%;"></p>
        <div class="tm-grid-3">
          <p><label>Dosya URL veya YouTube ID</label><br><input type="text" name="tm_materials[${idx}][url]" class="regular-text tm-media-input"> <button type="button" class="button tm-upload-btn">Dosya Seç</button></p>
          <p><label>Ana Buton Metni</label><br><input type="text" name="tm_materials[${idx}][btn_label]" placeholder="Aç / İndir"></p>
          <p><label>Arşiv Linki & Metni</label><br><input type="url" name="tm_materials[${idx}][archive_url]" placeholder="https://..."> <input type="text" name="tm_materials[${idx}][archive_label]" placeholder="Tümü"></p>
        </div>
        <button type="button" class="button tm-remove-row">Materyali Kaldır</button>
      </div>`;
    list.append(html);
  });

  // Add Tour Stop
  $('#tm-add-stop').on('click', function () {
    const list = $('#tm-stops-list');
    const idx = list.children('.tm-repeater-row').length;
    const html = `
      <div class="tm-repeater-row">
        <div class="tm-grid-4">
          <p><label>Tarih / Saat</label><br><input type="text" name="tm_tour_stops[${idx}][date]" placeholder="15 Kasım 2026 - 14:00"></p>
          <p><label>Şehir</label><br><input type="text" name="tm_tour_stops[${idx}][city]" placeholder="İzmir"></p>
          <p><label>Mekan / Sahne</label><br><input type="text" name="tm_tour_stops[${idx}][venue]" placeholder="Sahne Adı"></p>
          <p><label>Bilet / Etkinlik Linki</label><br><input type="url" name="tm_tour_stops[${idx}][ticket_url]" placeholder="https://..."></p>
        </div>
        <button type="button" class="button tm-remove-row">Durağı Kaldır</button>
      </div>`;
    list.append(html);
  });
});

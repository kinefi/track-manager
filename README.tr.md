# Track Manager (WordPress Eklentisi)

[English](README.md) | **Türkçe**

Müzisyenler, gruplar, eğitimciler ve bağımsız yapımlar için **Şarkı**, **Albüm** ve **Turne** sayfalarını blok editörün içinde hazırlayan WordPress eklentisi.

## Özellikler

- **Editör içinde kart düzenleyici:** Alanları doldurun, tek tıkla canlı önizlemeye geçin.
- **Tek menü ve genel ayarlar:** Renkler, varsayılan metinler ve arşiv linkleri **Track Manager → Ayarlar** altında.
- **Bloklar:** `track-manager/track-card`, `track-manager/album-card`, `track-manager/tour-card`. Normal yazı ve sayfalara da eklenebilir.
- **Söz ve akor:** `[Am]kelime` ve kelime ortasında `uçur[G]tma` desteklenir; düz sözler tek tıkla kopyalanır.
- **Sekmeli video oynatıcı:** Video klip, konser kaydı, karaoke, piyano.
- **Öğretmenler için çekmeceler:** PDF, nota görseli, ritim videosu, sözsüz altyapı.
- **Görüş kutusu:** Mesajlar **Track Manager → Görüşler** altında saklanır ve yöneticiye e-posta gider; spam koruması vardır.
- **Türkçe ve İngilizce** arayüz.

## Gereksinimler

- WordPress 7.1 veya üzeri
- PHP 8.4 veya üzeri

## Kurulum

1. `track-manager-1.4.0.zip` dosyasını **Eklentiler → Yeni Ekle → Eklenti Yükle** ile yükleyin.
2. **Track Manager** eklentisini etkinleştirin.
3. **Track Manager → Ayarlar** bölümünü doldurup albüm, şarkı veya turne oluşturun.

## Bilinmesi gerekenler

- Şarkı sayfaları `/sarkilar/…` adresindedir. Yerine geçtiği eski sayfalar için yönlendirme ekleyin.
- Nota ve görsel alanlarına wiki dosya sayfasını değil, doğrudan dosya adresini (`….jpg`) girin.
- Eklentiyi silmek, ayarlardan açıkça istemedikçe içeriğinizi silmez.
- Klasik temalar kartın üstüne kendi başlığını basar; çift görünüyorsa temanın sayfa ayarından gizleyin.

## Geliştirme

```sh
sh tests/run.sh                  # sözdizimi ve testler, WordPress gerekmez
php tools/extract-strings.php    # languages/track-manager.pot dosyasını yeniler
python3 tools/build-catalog.py   # tools/en_US.py'den İngilizce dosyaları üretir
```

Sürüm yayımlamak için sürüm numarasını ve CHANGELOG'u güncelleyip `v1.4.0` biçiminde etiket gönderin.

## Lisans

[GNU General Public License v3.0](LICENSE)

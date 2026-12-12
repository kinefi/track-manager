# Track Manager (WordPress Eklentisi)

[English](README.md) | **Türkçe**

Müzisyenler, gruplar, eğitimciler ve bağımsız yapımlar için **Şarkı**, **Albüm** ve **Turne** sayfalarını blok editörün içinde hazırlayan WordPress eklentisi.

## Özellikler

- **Editör içinde kart düzenleyici:** Alanları doldurun, tek tıkla canlı önizlemeye geçin.
- **Tek menü ve genel ayarlar:** Renkler, varsayılan metinler ve arşiv linkleri **Track Manager → Ayarlar** altında.
- **Bloklar:** `track-manager/track-card`, `track-manager/album-card`, `track-manager/tour-card`. Normal yazı ve sayfalara da eklenebilir.
- **Söz ve akor:** `[Am]kelime` ve kelime ortasında `uçur[G]tma` desteklenir; paylaş menüsünden metin kopyalanır, PDF alınır veya WhatsApp'ta paylaşılır. Akorları üst satırda olan metin tek tıkla ChordPro biçimine çevrilir.
- **Sekmeli video oynatıcı:** Video klip, konser kaydı, karaoke, piyano.
- **Öğretmenler için çekmeceler:** PDF, nota görseli, ritim videosu, sözsüz altyapı.
- **Görüş kutusu:** Mesajlar **Track Manager → Görüşler** altında saklanır ve yöneticiye e-posta gider; spam koruması vardır.
- **Şarkı sayfası:** Ana renkten türetilen bölüm renkleri, konu etiketleri, çizer adı, seslendirme videosu, bölüm gösterme/gizleme, düzenlenebilir başlık listeleri; WhatsApp, Telegram, Signal ve link kopyalama.
- **Şarkı kataloğu bloğu:** Kart/liste görünümü, materyal ikonları, ad ve sözlerde arama, etiket filtresi, yıla veya ada göre sıralama.
- **Sade sayfa şablonu:** Şarkı, albüm ve turne sayfalarında tema başlığı, yazar ve tarih görünmez (kapatılabilir).
- **Şarkı Editörü rolü:** Yalnız kendi şarkılarını girebilen ve medya yükleyebilen hazır rol.
- **İzin tablosu:** Yönetici dışındaki her rol için bölüm bazında izin; bölüm içinde WordPress rol kuralları geçerlidir.
- **Türkçe ve İngilizce** arayüz.

## Gereksinimler

- WordPress 7.1 veya üzeri
- PHP 8.4 veya üzeri

## Kurulum

1. [Son sürümden](https://github.com/kinefi/track-manager/releases/latest) (**Assets** bölümü) `track-manager-X.Y.Z.zip` dosyasını indirin ve **Eklentiler → Yeni Ekle → Eklenti Yükle** ile yükleyin.
2. **Track Manager** eklentisini etkinleştirin.
3. **Track Manager → Ayarlar** bölümünü doldurup albüm, şarkı veya turne oluşturun.

## Bilinmesi gerekenler

- Katalog için bir sayfaya **Şarkı Kataloğu** bloğunu ekleyin ve sayfanın adresini **Ayarlar → Tüm Şarkılar URL** alanına girin. Katalog yalnız Track Manager altında oluşturulan şarkıları listeler, elle yapılmış eski yazıları listelemez. Şarkının yılı albümünden gelir.
- Şarkı sayfaları `/sarkilar/…` adresindedir. Yerine geçtiği eski sayfalar için yönlendirme ekleyin.
- Nota ve görsel alanlarına wiki dosya sayfasını değil, doğrudan dosya adresini (`….jpg`) girin.
- Eklentiyi silmek, ayarlardan açıkça istemedikçe içeriğinizi silmez.
- Sade şablon yerine temanın şablonu seçilirse klasik temalar kartın üstüne kendi başlığını basar.
- Oyun: bu sitedeki bir sayfanın adresini (tema üstlüğü ve altlığı olmadan gösterilir) veya yayında olan bir HTML dosyasının adresini girin. WordPress ortam kütüphanesi varsayılan olarak `.html` yüklemeyi kabul etmez.

## Güncellemeler

Eklenti günde bir kez GitHub'dan `kinefi/track-manager` deposunun son sürümünü sorar. Kurulu sürümden yeniyse WordPress **Eklentiler** ekranında olağan güncelleme bildirimini gösterir ve tek tıkla güncellersiniz; hiçbir şey kendiliğinden kurulmaz. Yalnızca bu depodaki sürümün `track-manager-X.Y.Z.zip` dosyası kabul edilir. İstek, User-Agent başlığında eklenti sürümünü ve site adresini gönderir, başka bir şey göndermez. **Track Manager → Ayarlar** sayfasındaki düğme hemen denetler. Güncelleme yayınlamak için: sürümü artırın, CHANGELOG girişi ekleyin, sonra `git tag vX.Y.Z && git push origin vX.Y.Z` (sürüm akışı ZIP'i oluşturur).

## Geliştirme

```sh
sh tests/run.sh                  # sözdizimi ve testler, WordPress gerekmez
php tools/extract-strings.php    # languages/track-manager.pot dosyasını yeniler
python3 tools/build-catalog.py   # tools/en_US.py'den İngilizce dosyaları üretir
```

Sürüm yayımlamak için sürüm numarasını ve CHANGELOG'u güncelleyip `vX.Y.Z` biçiminde etiket gönderin.

## Lisans

[GNU General Public License v3.0](LICENSE)

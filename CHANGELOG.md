# Changelog

## [1.3.1] - 2026-12-09
### Fixed
- Fixed unescaped apostrophes in `blocks/track-card/index.js` causing a JavaScript `SyntaxError` in the Gutenberg block editor.
- Explicitly declared WordPress block editor script dependencies (`wp-core-data`, `wp-server-side-render`, etc.) in `BlockRegistrar.php`.
- Removed legacy `MetaBoxes.php`, `admin-meta.js`, and `admin.css` files from the release package.

## [1.3.0] - 2026-12-09
### Changed
- **In-Editor Block Architecture**: Replaced bottom classic Meta Boxes with native REST-backed post meta (`PostMeta.php`) and interactive card-based builders directly inside the Gutenberg editor for Tracks, Albums, and Tours.
- **One-Click Live Preview Toggle**: Added instant switching between **Edit Fields** and **Live Preview** inside `Track Card`, `Album Card`, and `Tour Card` blocks.
- **Streamlined Album Builder**: Simplified Album editing to title, cover image, release year, short note, streaming links, and automatic tracklist aggregation.
- **Tag-Style Album & Tour Linking**: Select albums and tours on a track with clickable visual chips inside the editor.

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.2.0] - 2026-12-09

### Added
- Pre-populated standard 4 video tab slots (`Video Klip`, `Konser Kaydı`, `Karaoke`, `Piyano Çalım`) when creating or editing a Track so editors only fill in the YouTube URLs/IDs.
- Pre-populated standard 5 "Öğretmenler İçin" accordion material slots (`Etkinlik Kitabı Çalışması`, `Ritmik Eşlik Videosu`, `Piyano Notaları`, `Melodika / Flüt Notaları`, `Sözsüz Altyapı`) with ready-made icons, descriptions, and button labels; unfilled slots remain hidden on the frontend.
- Global default archive URL settings (`Tüm Şarkılar`, `Tüm Kitaplar`, `Tüm Oyunlar`, `Tüm Etkinlikler`, `Tüm Ritmik Eşlik Videoları`, `Tüm Piyano Notaları`, `Tüm Melodika & Flüt Notaları`, `Tüm Karaoke Altyapıları`) under **Track Manager → Ayarlar**.

## [1.1.0] - 2026-12-09

### Added
- Unified top-level **Track Manager** admin menu grouping Tracks, Albums, Tours, Music Tags, and Settings.
- Global Settings page (`Track Manager → Ayarlar`) for default hero background color, accent/surface palette, default materials section title, and feedback form toggle.

## [1.0.0] - 2026-12-09

### Added
- Custom Post Types for Tracks (`tm_track`), Albums (`tm_album`), and Tours (`tm_tour`) with `tm_tag` taxonomy.
- Native dynamic Gutenberg blocks: `track-manager/track-card`, `track-manager/album-card`, and `track-manager/tour-card`.
- ChordPro parser for automatic `.ac-group` chord-over-word rendering and plain lyrics extraction.
- Multi-tab YouTube video switcher, collapsible materials accordion (PDF, A4 image, audio, video), interactive iframe embeds, social sharing bar, and AJAX feedback form.

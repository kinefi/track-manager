# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and [Semantic Versioning](https://semver.org/).

## [1.4.0] - 2026-12-10

### Upgrading
- On first load, per-post copies of global defaults (header colour, archive links, section titles) that still equal the current setting are removed, so those posts follow the settings again. Back up the database before updating.

### Fixed
- Deleting the plugin no longer deletes songs, albums and tours. Removal is now opt-in under **Settings → When the Plugin is Deleted**.
- The feedback form no longer shows "thank you" when sending failed, and works on page-cached sites.
- Feedback is stored under **Track Manager → Görüşler** before the e-mail is sent, with a honeypot and an hourly limit per visitor.
- The "show feedback form" setting now has an effect.
- Opening the editor no longer copies global defaults into the post.
- Chords inside a word and consecutive chords render correctly; no more extra blank lines in the chord view.
- "Copy" copies the plain lyrics.
- More YouTube URL forms (`watch?feature=…&v=`, `/live/`, mobile, music, nocookie); invalid values are hidden.
- Lists (videos, materials, tour stops, streaming links) are sanitised on save and on output.
- Editor styles load inside the iframed editor of WordPress 7.1.
- One `<h1>` per song, album and tour page.

### Added
- English translation, `README.tr.md`, test suite, and the Tests / Security / Release workflows.
- Settings for the default story book description and the page heading.

## [1.3.1] - 2026-12-09

### Fixed
- Unescaped apostrophes in `blocks/track-card/index.js` causing a `SyntaxError` in the block editor.
- Declared the block editor script dependencies in `BlockRegistrar.php`.
- Removed legacy `MetaBoxes.php`, `admin-meta.js` and `admin.css`.

## [1.3.0] - 2026-12-09

### Changed
- Replaced classic meta boxes with REST-backed post meta and card-based builders inside the block editor.
- Added the Edit Fields / Live Preview toggle to all three cards.
- Simplified album editing and added chip-style album and tour linking.

## [1.2.0] - 2026-12-09

### Added
- Pre-filled video tabs and "Öğretmenler İçin" material drawers; empty ones stay hidden.
- Global default archive URL settings.

## [1.1.0] - 2026-12-09

### Added
- Unified **Track Manager** admin menu and global settings page.

## [1.0.0] - 2026-12-09

### Added
- Track, Album and Tour post types, `tm_tag` taxonomy, three dynamic blocks, chord parser, video tabs, materials accordion, sharing bar and feedback form.

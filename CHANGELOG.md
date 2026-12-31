# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and [Semantic Versioning](https://semver.org/).

## [1.14.0] - 2026-12-31

### Added
- Playlist block: a scrolling song list with adjustable height and width, large play and stop buttons with adjustable size, a switch for song numbers, and more colours with a palette and code box.
- A "Year" field on songs; when empty the album's year is used.

### Changed
- Clicking the playing song pauses it.
- Play counts are shown to administrators only.
- Cover images with transparency have a white background.

## [1.13.0] - 2026-12-29

### Added
- Playlist block: icons next to the song page button for the video, book, chords, game and teacher materials the song offers; each opens that part of the song page.
- Playlist block settings for background, player box, text and accent colours, and switches for the year, status text, song page button and material icons.

## [1.12.0] - 2026-12-29

### Added
- Playlist block option "Visitors can make their own list": pick and order songs, then copy, bookmark or share the link (WhatsApp, Telegram, X, Facebook, Bluesky, e-mail, Signal, copy, or the device's share menu). The list is kept in the visitor's browser; nothing is stored on the site.

## [1.11.0] - 2026-12-28

### Added
- Saved playlists under Track Manager → Playlists: pick songs, set their order and show the list with the Playlist block. Roles that can edit songs can edit playlists.

## [1.10.0] - 2026-12-28

### Changed
- All cards and blocks use the theme's font.

### Removed
- The bundled Quicksand and Fredoka font files.

## [1.9.0] - 2026-12-28

### Added
- Playlist block: a player with search (titles and lyrics), sorting and automatic playing of the next song. It lists all songs with an MP3, or one album or topic tag.
- Site-wide play counts for the "Most played" order. A salted hash of the visitor's address is kept for 10 minutes so reloading does not count twice.

### Changed
- Quicksand and Fredoka are now served by the plugin; pages no longer load fonts from Google.

## [1.8.0] - 2026-12-19

### Added
- The Song Editor can now work with everything in Track Manager: songs, albums, tours, tags, illustrators and the heading lists. Feedback and Settings stay with administrators, and the editor cannot delete other people's items. Existing Song Editor roles are updated automatically.
- Song length is filled in automatically from the MP3 when it is chosen (and on request); album lists fall back to the length WordPress read from the file.
- "Tab name" of a video and "drawer title" of a teacher material are now drop-down lists with editable options.
- The "Etkinlik Kitabı Çalışması" drawer shows a Canva embed with a download button that opens the Canva file. New content type "Canva embed" for any drawer.
- Settings: "Buy the book" address.

### Changed
- The "Buy the book" and "All books" buttons are the same on every song page and come from the settings.
- The interactive game is laid out at a design size (default 1280 x 720, editable) and scaled to fit the page and full screen, so it no longer needs scrolling.

### Fixed
- Typing in the song editor was slow: every keystroke rewrote the whole post. Text fields now hand over their text after a short pause or when you leave the field.

### Removed
- Bandcamp links.

## [1.7.3] - 2026-12-19

### Fixed
- The Song Editor still got "not allowed to access this page" on **New Song**. Users without the plain post capability now get songs, albums and tours as their own menus instead of items under "Track Manager", which WordPress accepts. Other roles keep the grouped menu. This replaces the workaround of 1.7.2.

## [1.7.2] - 2026-12-18

### Fixed
- Song Editor (and any role without the plain post capability) got "not allowed to access this page" when opening **New Song**. This is a WordPress core flaw for post types placed in a custom menu; the plugin now works around it for its own post types.

### Changed
- The permissions table shows the Song Editor role as a locked row (songs only).

## [1.7.1] - 2026-12-12

### Added
- **Song Editor** role (`tm_song_editor`) for people who should only enter songs: they can write, publish and delete their own songs and upload media, and nothing else on the site (no posts, pages, comments, albums or tours). After logging in they land on the song list. Existing roles are not touched. The role is removed on uninstall only when "delete all content" is switched on.

### Changed
- Assigning tags and illustrators needs the plugin's own access capability instead of `edit_posts`.
- `block.json` files no longer carry a version, and the README no longer names one. A new release changes the version only in `track-manager.php` and the CHANGELOG.

## [1.7.0] - 2026-12-12

### Added
- Update notices from GitHub releases, as in Konser Takvimi: once a day the plugin asks GitHub for the latest release and WordPress shows the usual update notice on the Plugins screen. Nothing is installed automatically. **Settings → Check for updates now** checks at once.
- The plugin header carries `Update URI`, so WordPress never offers an unrelated wordpress.org plugin of the same name.

### Privacy
- The daily check contacts `api.github.com` and sends only the plugin version and the site address in the User-Agent header.

## [1.6.1] - 2026-12-11

### Added
- Permissions table in the settings: choose for each non-administrator role whether it may work with songs, albums, tours, lists (tags, illustrators, section headings) and feedback. No new roles; defaults match the previous behaviour.

### Changed
- Songs, albums and tours have their own capabilities, derived from the role's post capabilities.
- Adding an illustrator and editing section headings in the song editor need the "lists" permission.

## [1.6.0] - 2026-12-11

### Added
- **Song Catalogue** block: card and list views, material icons (MP3, chords, book, sheet music, game), instant search in titles and lyrics (works without Turkish characters), one-click topic filter, and sorting by album release year or alphabetically.
- When **Settings → All Songs URL** points to a page with the catalogue, the hashtags on song pages open it filtered.

## [1.5.0] - 2026-12-11

### Upgrading
- Song, album and tour pages now use the plugin's plain page template (no theme title, author or date). To keep the theme's template, change **Settings → Song, Album and Tour Page Template**.
- The "page heading" setting of 1.4.0 is replaced by that setting.
- Section backgrounds on song pages are now tinted from the song's main colour; the two card colour settings apply to albums and tours only.

### Added
- Illustrator list with a credit line under the cover, prefilled with ten names.
- Editable dropdowns for the story book, teacher materials and game headings.
- Album dropdown in the song editor, with adding a new album in place.
- Show/hide switch for each section of a song page.
- Narration video button in the story book section.
- "Share" menu on the lyrics: copy text, download PDF (print dialogue), WhatsApp.
- Converter from chords-above-words to ChordPro.
- Full screen button and optional fixed height for games; pages of this site are embedded without theme header and footer.

### Changed
- Song pages show topic hashtags instead of the album button; the album name in the description is the link.
- Sharing offers WhatsApp, Telegram, Signal and copy link. Instagram and Facebook were removed.
- Chords and the syllables where they change are bold.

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

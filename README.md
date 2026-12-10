# Track Manager (WordPress Plugin)

**English** | [Türkçe](README.tr.md)

Modern, block-based WordPress plugin for musicians, bands, educators, and independent labels to manage **Tracks**, **Albums**, and **Tours** with rich interactive layouts and native in-editor visual builders.

## Features

- **In-Editor Visual Card Builders**: Edit Tracks, Albums, and Tours directly inside the Gutenberg block editor with pre-populated template cards and one-click **Live Preview** switching — no bottom meta boxes required.
- **Unified Admin Menu & Global Settings**: Manage Tracks, Albums, Tours, Tags, and global theme colors/archive defaults from a single **Track Manager** menu.
- **Native Gutenberg Blocks (`apiVersion: 3`)**: No shortcodes required. Dedicated `Track Card` (`track-manager/track-card`), `Album Card` (`track-manager/album-card`), and `Tour Card` (`track-manager/tour-card`) blocks that auto-populate on single CPT pages and can also be embedded into any standard post or page.
- **Interactive Lyrics & Chords**: Supports ChordPro syntax (`[Am]Word`) with instant tab switching between plain lyrics and chord-annotated lyrics, plus one-click copy.
- **Multi-Tab Video Player**: Embed multiple videos per track/album/tour (Official Video, Live Session, Karaoke, Tutorial) in a single tabbed player.
- **Expandable Materials Accordion**: Attach PDFs (activity sheets, booklets), A4 sheet music images, rhythm accompaniment videos, and instrumental backing tracks.
- **Interactive Embeds**: Built-in responsive containers for interactive storybooks (Canva, etc.) and web games/apps.
- **Safe Feedback Inbox**: Messages are stored under Track Manager → Görüşler and e-mailed to the site admin, with spam protection.
- **Turkish and English** interface.
- **Print-Ready**: Dedicated `@media print` stylesheet for printing lyrics, chords, and sheet music cleanly.

## Requirements

- **WordPress:** 7.1 or higher
- **PHP:** 8.4 or higher

## Installation

1. Upload `track-manager-1.4.0.zip` via **Plugins → Add New → Upload Plugin** in your WordPress admin dashboard.
2. Activate **Track Manager**.
3. Open **Track Manager → Ayarlar** to configure your default palette, section titles, and archive URLs, then create **Albums**, **Tracks**, or **Tours**.

## Good to know

- Song pages live under `/sarkilar/…`. Add redirects for older hand-made pages you replace.
- Sheet music and image fields need the direct file URL (`….jpg`), not a wiki file page.
- Deleting the plugin keeps your content unless you switch on removal in the settings.
- Classic themes print their own page title above the card; hide it in the theme's page settings if it looks doubled.

## Development

```sh
sh tests/run.sh                  # lint and tests, no WordPress needed
php tools/extract-strings.php    # refresh languages/track-manager.pot
python3 tools/build-catalog.py   # rebuild the English files from tools/en_US.py
```

To release, update the version and CHANGELOG, then push a `v1.4.0` style tag.

## License

This project is licensed under the [GNU General Public License v3.0](LICENSE).

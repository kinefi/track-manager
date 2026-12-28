# Track Manager (WordPress Plugin)

**English** | [Türkçe](README.tr.md)

Modern, block-based WordPress plugin for musicians, bands, educators, and independent labels to manage **Tracks**, **Albums**, and **Tours** with rich interactive layouts and native in-editor visual builders.

## Features

- **In-Editor Visual Card Builders**: Edit Tracks, Albums, and Tours directly inside the Gutenberg block editor with pre-populated template cards and one-click **Live Preview** switching — no bottom meta boxes required.
- **Unified Admin Menu & Global Settings**: Manage Tracks, Albums, Tours, Tags, and global theme colors/archive defaults from a single **Track Manager** menu.
- **Native Gutenberg Blocks (`apiVersion: 3`)**: No shortcodes required. Dedicated `Track Card` (`track-manager/track-card`), `Album Card` (`track-manager/album-card`), and `Tour Card` (`track-manager/tour-card`) blocks that auto-populate on single CPT pages and can also be embedded into any standard post or page.
- **Interactive Lyrics & Chords**: Supports ChordPro syntax (`[Am]Word`) with instant tab switching between plain lyrics and chord-annotated lyrics, plus a share menu (copy, PDF, WhatsApp) and a converter from chords-above-words.
- **Multi-Tab Video Player**: Embed multiple videos per track/album/tour (Official Video, Live Session, Karaoke, Tutorial) in a single tabbed player.
- **Expandable Materials Accordion**: Attach PDFs (activity sheets, booklets), A4 sheet music images, rhythm accompaniment videos, and instrumental backing tracks.
- **Interactive Embeds**: Built-in responsive containers for interactive storybooks (Canva, etc.) and web games/apps.
- **Safe Feedback Inbox**: Messages are stored under Track Manager → Görüşler and e-mailed to the site admin, with spam protection.
- **Song page details**: section colours tinted from the main colour, topic hashtags, illustrator credit, narration video, per-section show/hide, editable section headings, and sharing via WhatsApp, Telegram, Signal or copied link.
- **Song catalogue block**: card/list views, material icons, search in titles and lyrics, topic filter, sorting by year or title.
- **Playlist block**: audio player with search, sorting, play counts and autoplay; all songs, one album, one tag or a saved playlist (Track Manager → Playlists). Optionally, visitors can build their own list and share it as a link. The default order follows each song's "Order" number.
- **Plain page template**: song, album and tour pages without theme title, author or date (can be switched off).
- **Song Editor role**: a ready-made role that can only enter its own songs and upload media.
- **Permissions table**: allow or block each non-administrator role per area; within an area WordPress role rules apply.
- **Turkish and English** interface.
- **Print-Ready**: Dedicated `@media print` stylesheet for printing lyrics, chords, and sheet music cleanly.

## Requirements

- **WordPress:** 7.1 or higher
- **PHP:** 8.4 or higher

## Installation

1. Download the `track-manager-X.Y.Z.zip` file from the [latest release](https://github.com/kinefi/track-manager/releases/latest) (under **Assets**) and upload it via **Plugins → Add New → Upload Plugin** in your WordPress admin dashboard.
2. Activate **Track Manager**.
3. Open **Track Manager → Ayarlar** to configure your default palette, section titles, and archive URLs, then create **Albums**, **Tracks**, or **Tours**.

## Good to know

- For the catalogue, add the **Song Catalogue** block to a page and enter that page's address under **Settings → All Songs URL**. It lists songs created under Track Manager, not older hand-made posts. A song's year comes from its album.
- Song pages live under `/sarkilar/…`. Add redirects for older hand-made pages you replace.
- Sheet music and image fields need the direct file URL (`….jpg`), not a wiki file page.
- Deleting the plugin keeps your content unless you switch on removal in the settings.
- With the theme's template selected instead of the plain one, classic themes print their own title above the card.
- Games: enter the address of a page on this site (it is shown without theme header and footer) or of a hosted HTML file. WordPress does not accept `.html` uploads in the media library by default.

## Updates

Once a day the plugin asks GitHub for the latest release of `kinefi/track-manager`. When it is newer than the installed version, WordPress shows the usual update notice on the **Plugins** screen and you update with one click; nothing is installed automatically. Only the release's `track-manager-X.Y.Z.zip` of this repository is accepted. The request sends the plugin version and the site address in the User-Agent header and nothing else. **Track Manager → Settings** has a button to check at once. To publish an update: raise the version, add a CHANGELOG entry, then `git tag vX.Y.Z && git push origin vX.Y.Z` (the release workflow builds the zip).

## Development

```sh
sh tests/run.sh                  # lint and tests, no WordPress needed
php tools/extract-strings.php    # refresh languages/track-manager.pot
python3 tools/build-catalog.py   # rebuild the English files from tools/en_US.py
```

To release, update the version and CHANGELOG, then push a `vX.Y.Z` style tag.

## License

This project is licensed under the [GNU General Public License v3.0](LICENSE).

# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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

# Changelog

All notable changes to `filament-tweak` will be documented in this file.

## v1.0.0 - 2026-12-20

### Initial Release

- **Live Theme & Layout Customizer Drawer** for Filament v5 with two tabs (**Appearance** and **Layout**) and zero-FOUC `<head>` script restoration.
- **Appearance controls**: 1-click Presets (with SVG preview cards), Light/Dark/System color mode, OKLCH Accent Color & Gray Surface palettes, Border Radius, Font Family (lazy-loaded Google Fonts or local fonts), and Font Size scale.
- **Layout controls**: Sidebar Style (`default`, `inset`, `floating`), Topbar Style (`default`, `glass`, `floating`), Layout Mode (`default`, `compact` with centered icons and tooltips, `full` with native restore button), UI Density, Content Width, and LTR/RTL direction.
- **Developer customization API**: configurable trigger position (`TriggerPosition` enum or custom render hook), `visible(bool|Closure)`, `only()` / `except()` (`TweakFeature` enum) & per-section toggles, `addColor()` / `addGrayColor()` / `addFont()` / `addPreset()` or `merge: true` palette extension, `copyConfig(bool|Closure)` PHP snippet generator, custom `icon()`, and `sidebarShortcut()` (`Ctrl+B` / `Cmd+B`).
- **Persistence & Multi-panel isolation**: instant `localStorage` persistence out of the box plus optional database persistence (`persistInDatabase(true)`) with per-panel isolation, request caching, and server-side validation.
- **Localization & Security**: built-in English, French, and Arabic translations, CSP nonce support via `Vite::cspNonce()`, and Filament v5 native UI components.

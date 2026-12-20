# Changelog

All notable changes to `filament-tweak` will be documented in this file.

## v1.0.1 - 2026-12-20

### Fixed

- Support earlier Filament `5.0.x` releases by falling back to `Panel::hasDarkModeForced()` when `Panel::isDarkModeForced()` is unavailable.
- Resolve the database persistence endpoint via `$panel->generateRouteName(...)` with `Route::has()` and authentication checks so multi-domain panels and unauthenticated pages (such as login pages) never fail.
- Guard `drawer.blade.php` against `undefined` `KeyboardEvent.key` (browser autofill), non-Element tooltip targets, and restricted `localStorage` access.

**Full Changelog**: https://github.com/walid1508/filament-tweak/compare/v1.0.0...v1.0.1

## v1.0.0 — Initial Release - 2026-12-20

First stable release of **Filament Tweak**, a live UI and layout customizer drawer for **Filament v5**.

### Highlights

#### Appearance

- **Presets** (`Classic`, `Modern`, `Pro`, `Soft`) with live SVG preview cards.
- **Color Mode** switcher (`Light`, `Dark`, `System`) synced with Filament's native theme state.
- **Accent Color & Gray Surface Palettes** using OKLCH scales (`--primary-50..950` and `--gray-50..950`).
- **Border Radius** (`none`, `sm`, `md`, `lg`, `xl`) applied across cards, inputs, sidebar containers, and sidebar navigation items.
- **Font Family & Font Size** (`sm`, `md`, `lg`) with lazy-loaded Google Fonts or local fonts.

#### Layout

- **Sidebar Variants**: `default`, `inset`, and `floating`.
- **Topbar Styles**: `default`, `glass`, and `floating`.
- **Layout Modes**: `default`, `compact` (centered icon rail with tooltips), and `full` (hidden sidebar with a native restore button in the topbar).
- **UI Density** (`compact`, `default`, `comfortable`), **Content Width** (`default`, `full`), and **LTR / RTL** direction toggle.
- **Keyboard Shortcut**: `Ctrl+B` / `Cmd+B` to toggle the sidebar (ignored inside editable inputs and rich editors).

#### Developer API

- **Trigger Placement**: rendered next to the user avatar by default, or moved via `TriggerPosition` enum (`TopbarStart`, `TopbarEnd`, `SidebarFooter`, `FloatingBottomRight`, etc.) or any custom `PanelsRenderHook`.
- **Feature Visibility**: toggle controls with `only()`, `except()` (`TweakFeature` enum), per-section methods, or `visible(bool|Closure)`.
- **Custom Registries**: extend or replace palettes, fonts, and presets via `addColor()`, `addGrayColor()`, `addFont()`, `addPreset()`, or `merge: true`.
- **Copy PHP Config**: optional button (`copyConfig(true)`) to copy the current drawer state as a ready-to-paste `FilamentTweakPlugin::make()->defaults(...)` snippet.

#### Persistence & Security

- **Zero-FOUC `<head>` restoration** with automatic `Vite::cspNonce()` support.
- **Per-panel `localStorage` persistence** out of the box.
- **Optional Database Persistence** (`persistInDatabase(true)`) scoped by user and panel, with per-request query caching and dynamic server-side validation.
- **Translations**: English (`en`), French (`fr`), and Arabic (`ar`).

### Installation

```bash
composer require walid1508/filament-tweak


```
Register the plugin in your Filament `PanelProvider`:

```php
use Walid1508\FilamentTweak\FilamentTweakPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugin(FilamentTweakPlugin::make());
}


```
### Requirements

- PHP `^8.2`
- Filament `^5.0`

**Full Changelog**: https://github.com/walid1508/filament-tweak/commits/v1.0.0

## v1.0.0 - 2026-12-20

### Initial Release

- **Live Theme & Layout Customizer Drawer** for Filament v5 with two tabs (**Appearance** and **Layout**) and zero-FOUC `<head>` script restoration.
- **Appearance controls**: 1-click Presets (with SVG preview cards), Light/Dark/System color mode, OKLCH Accent Color & Gray Surface palettes, Border Radius, Font Family (lazy-loaded Google Fonts or local fonts), and Font Size scale.
- **Layout controls**: Sidebar Style (`default`, `inset`, `floating`), Topbar Style (`default`, `glass`, `floating`), Layout Mode (`default`, `compact` with centered icons and tooltips, `full` with native restore button), UI Density, Content Width, and LTR/RTL direction.
- **Developer customization API**: configurable trigger position (`TriggerPosition` enum or custom render hook), `visible(bool|Closure)`, `only()` / `except()` (`TweakFeature` enum) & per-section toggles, `addColor()` / `addGrayColor()` / `addFont()` / `addPreset()` or `merge: true` palette extension, `copyConfig(bool|Closure)` PHP snippet generator, custom `icon()`, and `sidebarShortcut()` (`Ctrl+B` / `Cmd+B`).
- **Persistence & Multi-panel isolation**: instant `localStorage` persistence out of the box plus optional database persistence (`persistInDatabase(true)`) with per-panel isolation, request caching, and server-side validation.
- **Localization & Security**: built-in English, French, and Arabic translations, CSP nonce support via `Vite::cspNonce()`, and Filament v5 native UI components.

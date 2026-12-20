# Filament Tweak

# Filament Tweak

[![Latest Version on Packagist](https://img.shields.io/packagist/v/walid1508/filament-tweak.svg?style=flat-square)](https://packagist.org/packages/walid1508/filament-tweak)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/walid1508/filament-tweak/tests.yml?branch=5.x&label=tests&style=flat-square)](https://github.com/walid1508/filament-tweak/actions/workflows/tests.yml)
[![PHPStan](https://img.shields.io/github/actions/workflow/status/walid1508/filament-tweak/phpstan.yml?branch=5.x&label=phpstan&style=flat-square)](https://github.com/walid1508/filament-tweak/actions/workflows/phpstan.yml)
[![Code Style](https://img.shields.io/github/actions/workflow/status/walid1508/filament-tweak/fix-code-style.yml?branch=5.x&label=code%20style&style=flat-square)](https://github.com/walid1508/filament-tweak/actions/workflows/fix-code-style.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/walid1508/filament-tweak.svg?style=flat-square)](https://packagist.org/packages/walid1508/filament-tweak)

**Live UI & layout customizer for Filament v5.**

Give every user of your Filament panel a sleek slide-over drawer to personalize their workspace in real time — **presets, theme, accent & surface colors, fonts, sidebar & topbar styles, layout modes, density, border radius, content width, font size, and LTR/RTL direction** — with **zero flash of unstyled content (FOUC)**, **no custom Tailwind theme required**, and **optional per-user database persistence**.


![Filament Tweak Demo](art/hero-demo.gif)


---

## Table of Contents

- [Requirements](#requirements)
- [Quick Start (3 Steps)](#quick-start-3-steps)
- [How It Works Under the Hood](#how-it-works-under-the-hood)
- [Appearance Tab Features](#appearance-tab-features)
  - [1. One-Click Presets](#1-one-click-presets)
  - [2. Theme (System / Light / Dark)](#2-theme-system--light--dark)
  - [3. Accent Color (Primary Palette)](#3-accent-color-primary-palette)
  - [4. Surface Color (Gray Palette)](#4-surface-color-gray-palette)
  - [5. Border Radius](#5-border-radius)
  - [6. Font Family](#6-font-family)
  - [7. Font Size](#7-font-size)
- [Layout Tab Features](#layout-tab-features)
  - [8. Sidebar Style](#8-sidebar-style)
  - [9. Topbar Style](#9-topbar-style)
  - [10. Layout Mode & Keyboard Shortcut](#10-layout-mode--keyboard-shortcut)
  - [11. UI Density](#11-ui-density)
  - [12. Content Width](#12-content-width)
  - [13. Text Direction (LTR / RTL)](#13-text-direction-ltr--rtl)
- [Positioning & Customizing the Trigger Button](#positioning--customizing-the-trigger-button)
- [Setting Default Values](#setting-default-values)
- [Enabling & Disabling Features (`only` / `except`)](#enabling--disabling-features-only--except)
- [Visibility & Permissions](#visibility--permissions)
- [Database Persistence (Optional)](#database-persistence-optional)
- [Copy PHP Config Button (Dev Helper)](#copy-php-config-button-dev-helper)
- [Programmatic JavaScript Events](#programmatic-javascript-events)
- [Translations & Publishing Views](#translations--publishing-views)
- [Full Configuration Reference](#full-configuration-reference)
- [Troubleshooting & FAQ](#troubleshooting--faq)
- [Testing & Quality Checks](#testing--quality-checks)
- [Changelog](#changelog)
- [Contributing](#contributing)
- [Security](#security)
- [Credits & License](#credits--license)

---

## Requirements

| Dependency | Version |
| :--- | :--- |
| PHP | `^8.2` (tested on 8.3 & 8.4) |
| Laravel | `^12.0` / `^13.0` |
| Filament | `^5.0` |

> [!NOTE]
> **No custom Tailwind theme is required.** Filament Tweak ships a self-contained CSS stylesheet automatically registered via `FilamentAsset`.

---

## Quick Start (3 Steps)

### Step 1 — Install the package via Composer

```bash
composer require walid1508/filament-tweak
```

### Step 2 — Register the plugin in your Filament Panel

Open your panel provider (for example `app/Providers/Filament/AdminPanelProvider.php`) and add `FilamentTweakPlugin::make()` inside `->plugins([...])` or `->plugin(...)`:

```php
<?php

namespace App\Providers\Filament;

use Filament\Panel;
use Filament\PanelProvider;
use Walid1508\FilamentTweak\FilamentTweakPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // ...
            ->plugin(FilamentTweakPlugin::make());
    }
}
```

### Step 3 — Publish Filament assets (if needed)

In most Laravel apps this runs automatically via `composer.json` scripts (`filament:upgrade`). If styles do not appear immediately, run:

```bash
php artisan filament:assets
```

That's it! Reload your panel — you will see the **Theme Settings** gear icon in the topbar right next to your user avatar.

![Trigger button in topbar](art/topbar-trigger.png)

---

## How It Works Under the Hood

Understanding these 3 behaviors avoids any surprises:

1. **Zero FOUC (No Flash on Reload)**: A tiny inline `<script>` is injected into `PanelsRenderHook::HEAD_START`. It reads saved preferences and applies `data-ft-*` attributes, CSS color variables (`--primary-*`, `--gray-*`), and fonts **before the browser paints the page**.
2. **Panel-Scoped `localStorage` by Default**: Without any migration or database setup, preferences are saved in the browser under `filament-tweak-preferences:{panelId}`. If your app has multiple panels (e.g. `/admin` and `/app`), each panel keeps its own preferences independently.
3. **Optional Database Persistence**: When you call `->persistInDatabase()`, preferences are also saved per user and per panel in your database (and synced across browsers/devices), using a single cached SQL query per page load.

---

## Appearance Tab Features

The drawer is organized into two tabs: **Appearance** and **Layout**.
*(If you disable every section in one tab, the tab bar automatically disappears and the remaining tab is shown directly.)*


![Appearance Tab](art/drawer-appearance.png)

### 1. One-Click Presets

Presets let users apply a complete, coordinated look in a single click. Four curated presets are built in:

| Key | Label | What it applies |
| :--- | :--- | :--- |
| `classic` | Classic | Default sidebar, default topbar, default layout & density, `md` radius, panel default surface |
| `modern` | Modern Glass | Floating sidebar, glass topbar, `lg` radius, `slate` surface |
| `pro` | Compact Pro | Inset sidebar, compact icon rail, compact density, `sm` radius, full width, `zinc` surface |
| `soft` | Soft & Warm | Floating sidebar, floating topbar, comfortable density, `xl` radius, `stone` surface |

> [!TIP]
> Presets automatically respect your disabled sections and restricted palettes — a preset will never apply a value from a section you disabled.

**Add your own preset alongside the built-in ones:**

```php
FilamentTweakPlugin::make()
    ->addPreset(
        name: 'minimal',
        prefs: [
            'sidebar' => 'inset',
            'topbar' => 'default',
            'radius' => 'none',
            'density' => 'compact',
            'gray' => 'neutral',
        ],
        label: 'Minimal',
    );
```

**Replace all built-in presets** (or merge a batch with `merge: true`):

```php
// Replace built-in presets completely
FilamentTweakPlugin::make()
    ->presets([
        'corporate' => [
            'label' => 'Corporate',
            'prefs' => ['sidebar' => 'default', 'radius' => 'sm', 'gray' => 'slate'],
        ],
    ]);

// Or append multiple presets while keeping the 4 built-in ones
FilamentTweakPlugin::make()
    ->presets([
        'corporate' => [
            'label' => 'Corporate',
            'prefs' => ['sidebar' => 'default', 'radius' => 'sm'],
        ],
    ], merge: true);

// Hide the Presets section completely
FilamentTweakPlugin::make()->presets(false);
```

---

### 2. Theme (System / Light / Dark)

Lets users switch between `system`, `light`, and `dark` themes.

- Automatically stays in sync with Filament's native user-menu theme switcher (including database persistence when enabled).
- **Automatically hidden** if your panel disables dark mode (`->darkMode(false)`) or forces dark mode (`->darkMode(true, isForced: true)`).

```php
// Manually hide the Theme section in the drawer
FilamentTweakPlugin::make()->theme(false);
```

---

### 3. Accent Color (Primary Palette)

Lets users switch Filament's primary color (`--primary-50` through `--primary-950`) live across buttons, links, active navigation items, badges, tabs, focus rings, and the drawer itself.

**Built-in options:** `default` *(your panel's configured primary color)*, `amber`, `indigo`, `blue`, `emerald`, `rose`, `violet`.

You can pass either a Filament `Color::*` constant **or any hex color string** (Filament automatically generates all 11 OKLCH shades):

```php
use Filament\Support\Colors\Color;

// Add your brand color on top of the 6 built-in colors
FilamentTweakPlugin::make()
    ->addColor('brand', '#ec4899')
    ->addColor('teal', Color::Teal);

// Add multiple colors while keeping the built-in ones
FilamentTweakPlugin::make()
    ->colors([
        'brand' => '#ec4899',
        'cyan' => Color::Cyan,
    ], merge: true);

// Replace built-in colors with ONLY your own list
FilamentTweakPlugin::make()
    ->colors([
        'brand' => '#ec4899',
        'indigo' => Color::Indigo,
    ]);

// Hide the Accent Color section
FilamentTweakPlugin::make()->colors(false);
```

---

### 4. Surface Color (Gray Palette)

Lets users switch Filament's neutral surface tone (`--gray-50` through `--gray-950`) — cool bluish (`slate`), crisp (`zinc`), classic (`gray`), pure (`neutral`), or warm (`stone`).

**Built-in options:** `default` *(your panel's configured gray color)*, `zinc`, `slate`, `gray`, `neutral`, `stone`.

```php
use Filament\Support\Colors\Color;

// Add a custom neutral surface color alongside the built-in ones
FilamentTweakPlugin::make()
    ->addGrayColor('warm', '#78716c');

// Replace the built-in gray palettes
FilamentTweakPlugin::make()
    ->grayColors([
        'zinc' => Color::Zinc,
        'slate' => Color::Slate,
    ]);

// Hide the Surface section
FilamentTweakPlugin::make()->grayColors(false);
```

---

### 5. Border Radius

Lets users switch global roundness across cards, sections, tables, modals, dropdowns, floating/inset sidebars, floating topbars, buttons, inputs, sidebar navigation items, badges, and the drawer preview cards themselves.

| Value | Label | Card Radius | Control Radius |
| :--- | :--- | :--- | :--- |
| `none` | `0` | `0px` | `0px` |
| `sm` | `SM` | `0.375rem` | `0.25rem` |
| `md` *(default)* | `MD` | `0.75rem` | `0.5rem` |
| `lg` | `LG` | `1rem` | `0.75rem` |
| `xl` | `XL` | `1.5rem` | `1rem` |

```php
// Hide the Border Radius section
FilamentTweakPlugin::make()->radius(false);
```

---

### 6. Font Family

Lets users switch the panel typography live (updating `--font-family` and `--font-sans`). External font stylesheets are **lazy-loaded** into `<head>` only when a user actually selects that font — zero external network requests when using `default`.

**Built-in options:** `default` *(panel's native font)*, `inter` (*Inter*), `jakarta` (*Plus Jakarta Sans*), `geist` (*Geist*), `mono` (*JetBrains Mono*).

```php
// Add a Google Font alongside the built-in fonts
FilamentTweakPlugin::make()
    ->addFont(
        name: 'poppins',
        family: "'Poppins', ui-sans-serif, system-ui, sans-serif",
        label: 'Poppins',
        url: 'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap',
    );

// Add a self-hosted / already-loaded local font (no external URL)
FilamentTweakPlugin::make()
    ->addFont(
        name: 'satoshi',
        family: "'Satoshi', ui-sans-serif, sans-serif",
        label: 'Satoshi',
        url: null,
    );

// Replace built-in fonts (or pass merge: true to keep them)
FilamentTweakPlugin::make()
    ->fonts([
        'poppins' => [
            'label' => 'Poppins',
            'family' => "'Poppins', sans-serif",
            'url' => 'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap',
        ],
    ]);

// Hide the Font Family section
FilamentTweakPlugin::make()->fonts(false);
```

---

### 7. Font Size

Adjusts the global root font scale for reading comfort and accessibility:

| Value | Label | Root Font Size |
| :--- | :--- | :--- |
| `sm` | Small | `93.75%` (~15px) |
| `md` *(default)* | Default | `100%` (16px) |
| `lg` | Large | `106.25%` (~17px) |

```php
// Hide the Font Size section
FilamentTweakPlugin::make()->fontScale(false);
```

---

## Layout Tab Features

![Layout Tab](art/drawer-layout.png)

### 8. Sidebar Style

Switch between three desktop (`>= 1024px`) sidebar styles in real time:

- `default` — Standard Filament sidebar.
- `inset` — Transparent sidebar with the main content elevated inside a rounded container card.
- `floating` — Detached floating sidebar card with rounded corners and soft shadow.


![Sidebar Variants](art/sidebar-variants.png)

You can restrict which variants users are allowed to pick:

```php
// Allow only Default and Floating (the Inset card is hidden AND rejected by server validation)
FilamentTweakPlugin::make()
    ->sidebarVariants(['default', 'floating']);

// Note: if you pass 1 variant or fewer, the Sidebar section hides automatically.
// Or explicitly hide the Sidebar section:
FilamentTweakPlugin::make()->sidebar(false);
```

---

### 9. Topbar Style

Switch between three topbar styles:

- `default` — Standard Filament topbar.
- `glass` — Translucent frosted-glass topbar (`backdrop-filter: blur(12px)`).
- `floating` — Detached floating topbar card with rounded corners (keeps exact `4rem` total height so no unwanted vertical scrollbar appears).

![Topbar Styles](art/topbar-styles.png)

```php
// Hide the Topbar section
FilamentTweakPlugin::make()->topbarStyle(false);
```

---

### 10. Layout Mode & Keyboard Shortcut

Switch between three desktop (`>= 1024px`) navigation layouts:

- `default` — Full sidebar with icons and labels.
- `compact` — Sleek icon-only sidebar rail (`4.5rem`) with centered icons and automatic hover tooltips.
- `full` — Hides the sidebar completely and expands the main content to 100% width.

![Compact Layout with Tooltips](art/compact-layout.png)

#### Keyboard Shortcut (`Ctrl+B` / `Cmd+B`)

Users can press `Ctrl+B` (Windows/Linux) or `Cmd+B` (macOS) at any time on desktop to toggle between `default` and `compact` (or restore from `full` back to `default`).

> [!NOTE]
> The shortcut automatically ignores keypresses inside `<input>`, `<textarea>`, `<select>`, and `contenteditable` elements — so `Ctrl+B` **never hijacks Bold formatting** inside Filament's RichEditor or MarkdownEditor.

```php
// Change the shortcut key to Ctrl+K / Cmd+K
FilamentTweakPlugin::make()->sidebarShortcut('k');

// Disable the keyboard shortcut completely
FilamentTweakPlugin::make()->sidebarShortcut(null);
```

#### Quick Restore Button

When the user switches to `full` layout (hiding the sidebar), a native Filament icon button (`<x-filament::icon-button>`) automatically appears next to the Theme Settings button so they can restore the sidebar in one click — without cluttering your app logo in `default` or `compact` modes.

```php
use Filament\View\PanelsRenderHook;

// Keep the toggle button visible in ALL layouts (not just Full layout)
FilamentTweakPlugin::make()
    ->sidebarToggle(true, onlyInFullLayout: false);

// Move the toggle button to another Filament render hook
FilamentTweakPlugin::make()
    ->sidebarToggleRenderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE);

// Hide the restore/toggle button completely (Ctrl+B still works!)
FilamentTweakPlugin::make()
    ->sidebarToggle(false);

// Hide the entire Layout section (also hides the restore button and disables Ctrl+B)
FilamentTweakPlugin::make()
    ->layout(false);
```

---

### 11. UI Density

Adjusts vertical spacing in Filament tables (`.fi-ta-*`), section headers/contents, and stats widgets:

- `compact` — Tighter rows & padding (ideal for data-heavy ERP/CRM tables).
- `default` — Filament's native spacing.
- `comfortable` — Extra breathing room.

```php
// Hide the Density section
FilamentTweakPlugin::make()->density(false);
```

---

### 12. Content Width

Lets users toggle between:

- `default` — Your panel's configured max content width (`Centered`).
- `full` — Expands `.fi-main` to `max-width: 100%` (`Full width`, great for wide monitors).

```php
// Hide the Content Width section
FilamentTweakPlugin::make()->contentWidth(false);
```

---

### 13. Text Direction (LTR / RTL)

Lets users toggle `<html dir="ltr">` and `<html dir="rtl">` live (including mirrored drawer transitions and tooltips).

```php
// Disable RTL switching (hides the Direction section, blocks dir override in <head>, and locks server validation)
FilamentTweakPlugin::make()->allowRtl(false);
```

---

## Positioning & Customizing the Trigger Button

By default, the settings trigger button is rendered **next to the user avatar in the topbar** (`PanelsRenderHook::USER_MENU_BEFORE`), while the slide-over drawer always mounts cleanly in `PanelsRenderHook::BODY_END` so it is never clipped by topbar or sidebar `overflow` / `z-index` rules.

### Option A — Use a built-in preset (`TriggerPosition` enum or string)

```php
use Walid1508\FilamentTweak\Enums\TriggerPosition;

FilamentTweakPlugin::make()
    ->triggerPosition(TriggerPosition::BottomRight); // or 'bottom-right'
```

| `TriggerPosition` Case | String Value | Where it renders | Style |
| :--- | :--- | :--- | :--- |
| `TriggerPosition::Topbar` *(default)* | `'topbar'` | `PanelsRenderHook::USER_MENU_BEFORE` | Inline icon button (before avatar) |
| `TriggerPosition::TopbarAfter` | `'topbar-after'` | `PanelsRenderHook::USER_MENU_AFTER` | Inline icon button (after avatar) |
| `TriggerPosition::Sidebar` | `'sidebar'` | `PanelsRenderHook::SIDEBAR_FOOTER` | Inline icon button (centered in sidebar footer) |
| `TriggerPosition::Floating` | `'floating'` | `PanelsRenderHook::BODY_END` | Floating round button (bottom-end) |
| `TriggerPosition::BottomRight` | `'bottom-right'` | `PanelsRenderHook::BODY_END` | Floating round button (bottom-end, RTL-aware) |
| `TriggerPosition::BottomLeft` | `'bottom-left'` | `PanelsRenderHook::BODY_END` | Floating round button (bottom-start, RTL-aware) |
| `TriggerPosition::TopRight` | `'top-right'` | `PanelsRenderHook::BODY_END` | Floating round button (top-end, below topbar) |
| `TriggerPosition::TopLeft` | `'top-left'` | `PanelsRenderHook::BODY_END` | Floating round button (top-start, below topbar) |

### Option B — Place it on ANY Filament render hook

```php
use Filament\View\PanelsRenderHook;

// Using triggerRenderHook()
FilamentTweakPlugin::make()
    ->triggerRenderHook(PanelsRenderHook::TOPBAR_START);

// Or pass any PanelsRenderHook constant directly to triggerPosition()
FilamentTweakPlugin::make()
    ->triggerPosition(PanelsRenderHook::GLOBAL_SEARCH_BEFORE);
```

### Customizing the Trigger Icon

By default, a crisp gear SVG icon is rendered. You can replace it with any Filament `Heroicon` enum case or icon name string:

```php
use Filament\Support\Icons\Heroicon;

FilamentTweakPlugin::make()
    ->icon(Heroicon::OutlinedPaintBrush);
    // or ->icon('heroicon-o-swatch')
```

---

## Setting Default Values

Use `->defaults(...)` to define the initial look of your panel (and the values restored when a user clicks **Reset**). All parameters are optional — unspecified ones keep their default values:

```php
FilamentTweakPlugin::make()
    ->defaults(
        sidebarVariant: 'floating',
        topbar: 'glass',
        layout: 'default',
        direction: 'ltr',
        density: 'default',
        radius: 'lg',
        contentWidth: 'default',
        fontScale: 'md',
        font: 'inter',
        color: 'indigo',
        gray: 'slate',
    );
```

| Parameter | Accepted Values | Default |
| :--- | :--- | :--- |
| `sidebarVariant` | `'default'`, `'inset'`, `'floating'` | `'default'` |
| `topbar` | `'default'`, `'glass'`, `'floating'` | `'default'` |
| `layout` | `'default'`, `'compact'`, `'full'` | `'default'` |
| `direction` | `'ltr'`, `'rtl'` | `'ltr'` |
| `density` | `'compact'`, `'default'`, `'comfortable'` | `'default'` |
| `radius` | `'none'`, `'sm'`, `'md'`, `'lg'`, `'xl'` | `'md'` |
| `contentWidth` | `'default'`, `'full'` | `'default'` |
| `fontScale` | `'sm'`, `'md'`, `'lg'` | `'md'` |
| `font` | `'default'` or any configured font key (`'inter'`, `'jakarta'`, `'geist'`, `'mono'`, …) | `'default'` |
| `color` | `'default'` or any configured color key (`'amber'`, `'indigo'`, …) | `'default'` |
| `gray` | `'default'` or any configured gray key (`'zinc'`, `'slate'`, …) | `'default'` |

---

## Enabling & Disabling Features (`only` / `except`)

You can control exactly which customization options appear in the drawer in two ways:

### Quick way: `only()` or `except()`

Pass `TweakFeature` enum cases (with full IDE autocomplete) or simple strings:

```php
use Walid1508\FilamentTweak\Enums\TweakFeature;

// Show ONLY Theme, Accent Color, and Sidebar (everything else is disabled)
FilamentTweakPlugin::make()
    ->only([
        TweakFeature::Theme,
        TweakFeature::Colors,
        TweakFeature::Sidebar,
    ]);

// Or keep everything EXCEPT Presets, Fonts, Surface, and RTL
FilamentTweakPlugin::make()
    ->except(['presets', 'fonts', 'gray', 'rtl']);
```

> [!TIP]
> Calling `->only([...])` preserves any custom colors, gray palettes, fonts, or presets you already registered before it.

### All Available `TweakFeature` Keys

| `TweakFeature` Enum | Accepted String Aliases | Individual Method |
| :--- | :--- | :--- |
| `TweakFeature::Presets` | `'presets'`, `'preset'` | `->presets(false)` |
| `TweakFeature::Theme` | `'theme'` | `->theme(false)` |
| `TweakFeature::Colors` | `'colors'`, `'color'`, `'accent'` | `->colors(false)` |
| `TweakFeature::Gray` | `'gray'`, `'grayColors'`, `'surface'` | `->grayColors(false)` |
| `TweakFeature::Radius` | `'radius'`, `'radii'`, `'border-radius'` | `->radius(false)` |
| `TweakFeature::Fonts` | `'fonts'`, `'font'`, `'font-family'` | `->fonts(false)` |
| `TweakFeature::FontScale` | `'fontScale'`, `'font-scale'`, `'font-size'` | `->fontScale(false)` |
| `TweakFeature::Sidebar` | `'sidebar'` | `->sidebar(false)` |
| `TweakFeature::Topbar` | `'topbar'`, `'topbarStyle'`, `'topbar-style'` | `->topbarStyle(false)` |
| `TweakFeature::Layout` | `'layout'` | `->layout(false)` |
| `TweakFeature::Density` | `'density'` | `->density(false)` |
| `TweakFeature::ContentWidth` | `'contentWidth'`, `'width'`, `'content-width'` | `->contentWidth(false)` |
| `TweakFeature::Rtl` | `'rtl'`, `'allowRtl'`, `'direction'`, `'dir'` | `->allowRtl(false)` |
| `TweakFeature::SidebarToggle` | `'sidebarToggle'`, `'sidebar-toggle'` | `->sidebarToggle(false)` |

> [!NOTE]
> Disabled sections are not only hidden in the UI — they are also **locked in server-side validation** when database persistence is enabled.

---

## Visibility & Permissions

You can restrict who is allowed to see and use Filament Tweak by passing a boolean or a Closure to `->visible(...)`:

```php
FilamentTweakPlugin::make()
    ->visible(fn (): bool => auth()->user()?->can('customize-ui') ?? false);
```

When `visible()` evaluates to `false`:
- The trigger button, sidebar restore button, and drawer are **not rendered at all**.
- The `<head>` script ignores `localStorage` and database preferences and applies **only your panel's `defaults()`** (so a non-authorized user on a shared browser never inherits another user's local tweaks).
- The database preferences POST endpoint returns `403 Forbidden`.

---

## Database Persistence (Optional)

By default, Filament Tweak stores preferences in the browser's `localStorage` (scoped per panel). If you want each authenticated user's preferences to follow them across devices and browsers:

### Step 1 — Publish and run the migration

```bash
php artisan vendor:publish --tag="filament-tweak-migrations"
php artisan migrate
```

This creates the `filament_tweak_preferences` table:

| Column | Type | Purpose |
| :--- | :--- | :--- |
| `user_type` / `user_id` | `morphs('user')` | Polymorphic link to any Eloquent user model |
| `panel_id` | `string` | Scopes preferences per Filament panel |
| `preferences` | `json` | All saved user tweaks |

*(A unique index on `(user_type, user_id, panel_id)` ensures one clean row per user and panel.)*

### Step 2 — Enable persistence on the plugin

```php
FilamentTweakPlugin::make()
    ->persistInDatabase();
```

That's all! Filament Tweak automatically registers an authenticated `POST /{panelPath}/filament-tweak/preferences` route (named `filament.{panelId}.filament-tweak.preferences.update`), validates every incoming field against your panel's allowed options, and caches the user lookup to a **single SQL query per page load**.

---

## Copy PHP Config Button (Dev Helper)

Want to design your panel's default look visually in the browser, then paste the exact PHP configuration straight into your `AdminPanelProvider.php`?

Enable the **Copy PHP config** button in local development:

```php
FilamentTweakPlugin::make()
    ->copyConfig(fn (): bool => app()->isLocal());
```

![Copy PHP Config Button](art/copy-config-button.png)

Clicking **Copy PHP config** copies a ready-to-paste snippet containing only the non-default settings you tweaked:

```php
FilamentTweakPlugin::make()
    ->defaults(
        sidebarVariant: 'floating',
        topbar: 'glass',
        radius: 'lg',
        color: 'indigo',
        gray: 'slate',
    )
```

---

## Programmatic JavaScript Events

You can control Filament Tweak from any custom Blade view, Livewire component, or Alpine.js component:

```js
// Open the Theme Settings drawer
window.dispatchEvent(new CustomEvent('ft-open-drawer'));

// Toggle the Theme Settings drawer open/closed
window.dispatchEvent(new CustomEvent('ft-toggle-drawer'));

// Toggle sidebar between default and compact (desktop >= 1024px)
window.dispatchEvent(new CustomEvent('ft-toggle-sidebar'));

// Programmatically update one or more preferences (updates DOM, localStorage, and DB)
window.dispatchEvent(new CustomEvent('ft-prefs-updated', {
    detail: {
        sidebar: 'floating',
        density: 'compact',
        color: 'indigo',
    },
}));
```

---

## Translations & Publishing Views

Built-in translations are included for:
- **English** (`en`)
- **French** (`fr`)
- **Arabic** (`ar`)

To customize translations or add another language:

```bash
php artisan vendor:publish --tag="filament-tweak-translations"
```

To customize the Blade views (advanced):

```bash
php artisan vendor:publish --tag="filament-tweak-views"
```

---

## Full Configuration Reference

Here is a complete example showing all available options in one place:

```php
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Walid1508\FilamentTweak\Enums\TriggerPosition;
use Walid1508\FilamentTweak\Enums\TweakFeature;
use Walid1508\FilamentTweak\FilamentTweakPlugin;

FilamentTweakPlugin::make()
    // Visibility & dev helpers
    ->visible(fn (): bool => auth()->check())
    ->copyConfig(fn (): bool => app()->isLocal())

    // Trigger button placement & icon
    ->triggerPosition(TriggerPosition::Topbar)
    ->icon(Heroicon::OutlinedPaintBrush)

    // Sidebar restore button & keyboard shortcut
    ->sidebarToggle(true, onlyInFullLayout: true)
    ->sidebarToggleRenderHook(PanelsRenderHook::USER_MENU_BEFORE)
    ->sidebarShortcut('b')

    // Add custom colors, gray surfaces, fonts, or presets (use merge: true or add* helpers)
    ->addColor('brand', '#ec4899')
    ->addColor('teal', Color::Teal)
    ->addGrayColor('warm', '#78716c')
    ->addFont(
        name: 'poppins',
        family: "'Poppins', ui-sans-serif, system-ui, sans-serif",
        label: 'Poppins',
        url: 'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap',
    )
    ->addPreset('minimal', ['sidebar' => 'inset', 'radius' => 'none'], 'Minimal')

    // Restrict sidebar variants or filter visible features
    ->sidebarVariants(['default', 'inset', 'floating'])
    ->except([TweakFeature::Rtl]) // or ->only([...])

    // Panel defaults
    ->defaults(
        sidebarVariant: 'default',
        topbar: 'default',
        layout: 'default',
        direction: 'ltr',
        density: 'default',
        radius: 'md',
        contentWidth: 'default',
        fontScale: 'md',
        font: 'default',
        color: 'default',
        gray: 'default',
    )

    // Optional database persistence
    ->persistInDatabase(true);
```

---

## Troubleshooting & FAQ

### Styles do not appear or didn't update after upgrading
Run the Filament asset publisher and clear browser/view cache:

```bash
php artisan filament:assets
php artisan view:clear
```

### Does it work with Filament SPA mode (`->spa()`)?
Yes. The trigger button is stateless (safe inside `x-persist`), and the drawer cleans up all global event listeners in Alpine's `destroy()` hook on navigation.

### Does it work with multiple Filament panels?
Yes. Both `localStorage` (`filament-tweak-preferences:{panelId}`) and the database table (`panel_id` column) isolate preferences per panel automatically.

### Why doesn't the Theme section appear in the drawer?
If your Filament panel disables dark mode (`->darkMode(false)`) or forces it (`->darkMode(true, isForced: true)`), Filament Tweak hides the Theme section automatically so users cannot override your panel's dark mode policy.

---

## Testing & Quality Checks

```bash
composer test          # Run Pest test suite
composer analyse       # Run PHPStan static analysis
composer test:lint     # Check code style with Laravel Pint
composer test:refactor # Check Rector rules (dry-run)
```

## Changelog

Please see [CHANGELOG.md](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING.md](.github/CONTRIBUTING.md) for details.

## Security

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits & License

- [Walid DK](https://github.com/walid1508)
- [All Contributors](../../contributors)

The MIT License (MIT). Please see [LICENSE.md](LICENSE.md) for more information.

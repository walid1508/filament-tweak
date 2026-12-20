<?php

use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentView;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Js;
use Walid1508\FilamentTweak\Enums\TweakFeature;
use Walid1508\FilamentTweak\FilamentTweakPlugin;

it('has the expected plugin id and default configuration', function (): void {
    $plugin = FilamentTweakPlugin::make();
    $config = $plugin->getConfig();

    expect($plugin->getId())->toBe('filament-tweak')
        ->and($config['sidebarVariants'])->toBe(['default', 'inset', 'floating'])
        ->and($config['topbarStyles'])->toBe(['default', 'glass', 'floating'])
        ->and($config['densities'])->toBe(['compact', 'default', 'comfortable'])
        ->and($config['radii'])->toBe(['none', 'sm', 'md', 'lg', 'xl'])
        ->and($config['contentWidths'])->toBe(['default', 'full'])
        ->and($config['fontScales'])->toBe(['sm', 'md', 'lg'])
        ->and(array_keys($config['colors']))->toBe(['amber', 'indigo', 'blue', 'emerald', 'rose', 'violet'])
        ->and(array_keys($config['grayColors']))->toBe(['zinc', 'slate', 'gray', 'neutral', 'stone'])
        ->and(array_keys($config['fonts']))->toBe(['inter', 'jakarta', 'geist', 'mono'])
        ->and(array_keys($config['presets']))->toBe(['classic', 'modern', 'pro', 'soft'])
        ->and($config['allowRtl'])->toBeTrue()
        ->and($config['copyConfig'])->toBeFalse()
        ->and($config['triggerPosition'])->toBe('topbar')
        ->and($config['sections'])->toBe([
            'presets' => true,
            'theme' => true,
            'colors' => true,
            'grayColors' => true,
            'fonts' => true,
            'fontScale' => true,
            'radius' => true,
            'sidebar' => true,
            'topbar' => true,
            'layout' => true,
            'density' => true,
            'contentWidth' => true,
        ])
        ->and($config['defaults'])->toBe([
            'sidebar' => 'default',
            'topbar' => 'default',
            'layout' => 'default',
            'dir' => 'ltr',
            'density' => 'default',
            'radius' => 'md',
            'width' => 'default',
            'fontScale' => 'md',
            'font' => 'default',
            'color' => 'default',
            'gray' => 'default',
        ]);
});

it('can retrieve the registered plugin instance via get()', function (): void {
    $plugin = FilamentTweakPlugin::make()->allowRtl(false);

    $panel = Panel::make()
        ->id('get-test')
        ->path('get-test')
        ->plugin($plugin);

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    expect(FilamentTweakPlugin::get())->toBe($plugin)
        ->and(FilamentTweakPlugin::get()->allowsRtl())->toBeFalse();
});

it('customizes sidebar variants, rtl support, colors, and all defaults', function (): void {
    $plugin = FilamentTweakPlugin::make()
        ->sidebarVariants(['default', 'floating'])
        ->allowRtl(false)
        ->colors([
            'teal' => Color::Teal,
            'brand' => '#ec4899',
        ])
        ->grayColors([
            'slate' => Color::Slate,
            'warm' => '#78716c',
        ])
        ->fonts([
            'poppins' => [
                'label' => 'Poppins',
                'family' => "'Poppins', sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Poppins&display=swap',
            ],
        ])
        ->presets([
            'custom' => [
                'label' => 'Custom',
                'prefs' => ['sidebar' => 'floating', 'radius' => 'lg'],
            ],
        ])
        ->defaults(
            sidebarVariant: 'inset',
            layout: 'compact',
            direction: 'rtl',
            density: 'compact',
            radius: 'lg',
            contentWidth: 'full',
            fontScale: 'lg',
            color: 'teal',
            gray: 'slate',
            topbar: 'glass',
            font: 'poppins',
        );

    $config = $plugin->getConfig();

    expect($config['sidebarVariants'])->toBe(['default', 'floating'])
        ->and($config['allowRtl'])->toBeFalse()
        ->and(array_keys($config['colors']))->toBe(['teal', 'brand'])
        ->and($config['colors']['brand'])->toHaveKeys([50, 500, 950])
        ->and(array_keys($config['grayColors']))->toBe(['slate', 'warm'])
        ->and(array_keys($config['fonts']))->toBe(['poppins'])
        ->and(array_keys($config['presets']))->toBe(['custom'])
        ->and($config['defaults'])->toBe([
            'sidebar' => 'inset',
            'topbar' => 'glass',
            'layout' => 'compact',
            'dir' => 'rtl',
            'density' => 'compact',
            'radius' => 'lg',
            'width' => 'full',
            'fontScale' => 'lg',
            'font' => 'poppins',
            'color' => 'teal',
            'gray' => 'slate',
        ]);
});

it('keeps unspecified default values intact when partially overriding defaults', function (): void {
    $plugin = FilamentTweakPlugin::make()
        ->defaults(sidebarVariant: 'floating')
        ->defaults(layout: 'compact')
        ->defaults(density: 'comfortable')
        ->defaults(direction: 'rtl');

    expect($plugin->getConfig()['defaults'])->toBe([
        'sidebar' => 'floating',
        'topbar' => 'default',
        'layout' => 'compact',
        'dir' => 'rtl',
        'density' => 'comfortable',
        'radius' => 'md',
        'width' => 'default',
        'fontScale' => 'md',
        'font' => 'default',
        'color' => 'default',
        'gray' => 'default',
    ]);
});

it('scopes localStorage key per panel and applies defaults and accent colors in head script', function (): void {
    $panel = Panel::make()
        ->id('head-script-panel')
        ->path('head-script-panel')
        ->plugin(
            FilamentTweakPlugin::make()
                ->allowRtl(false)
                ->colors(['brand' => '#6366f1'])
                ->defaults(
                    sidebarVariant: 'floating',
                    layout: 'compact',
                    density: 'compact',
                    radius: 'lg',
                    contentWidth: 'full',
                    fontScale: 'sm',
                    color: 'brand',
                ),
        );

    $panel->register();
    $panel->boot();

    $headHtml = FilamentView::renderHook(PanelsRenderHook::HEAD_START)->toHtml();

    expect($headHtml)
        ->toContain((string) Js::from('filament-tweak-preferences:head-script-panel'))
        ->toContain('const allowRtl = false;')
        ->toContain('root.dataset.ftSidebar')
        ->toContain('root.dataset.ftTopbar')
        ->toContain('root.dataset.ftLayout')
        ->toContain('root.dataset.ftDensity')
        ->toContain('root.dataset.ftRadius')
        ->toContain('root.dataset.ftWidth')
        ->toContain('root.dataset.ftFontScale')
        ->toContain("root.style.setProperty('--primary-' + shade, value)")
        ->toContain("root.style.setProperty('--gray-' + shade, value)")
        ->toContain("root.style.setProperty('--font-family', font.family)");
});

it('supports visibility control via boolean or closure', function (): void {
    $isAllowed = false;

    $plugin = FilamentTweakPlugin::make()
        ->visible(function () use (&$isAllowed): bool {
            return $isAllowed;
        });

    $panel = Panel::make()
        ->id('visibility-panel')
        ->path('visibility-panel')
        ->plugin($plugin);

    $panel->register();
    $panel->boot();

    expect($plugin->isVisible())->toBeFalse()
        ->and(FilamentView::renderHook(PanelsRenderHook::HEAD_START)->toHtml())->toContain('const useSavedPreferences = false;')
        ->and(FilamentView::renderHook(PanelsRenderHook::USER_MENU_BEFORE)->toHtml())->toBe('')
        ->and(FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml())->toBe('');

    $isAllowed = true;

    expect($plugin->isVisible())->toBeTrue()
        ->and(FilamentView::renderHook(PanelsRenderHook::HEAD_START)->toHtml())->toContain('const useSavedPreferences = true;')
        ->and(FilamentView::renderHook(PanelsRenderHook::USER_MENU_BEFORE)->toHtml())
        ->toContain('ft-trigger')
        ->toContain('ft-sidebar-restore')
        ->and(FilamentView::renderHook(PanelsRenderHook::TOPBAR_START)->toHtml())->toBe('')
        ->and(FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml())->toContain('ft-drawer');
});

it('supports custom trigger icons via Heroicon enum or icon string', function (): void {
    $panel = Panel::make()
        ->id('custom-icon-panel')
        ->path('custom-icon-panel')
        ->plugin(
            FilamentTweakPlugin::make()->icon(Heroicon::OutlinedPaintBrush),
        );

    $panel->register();
    $panel->boot();

    $triggerHtml = FilamentView::renderHook(PanelsRenderHook::USER_MENU_BEFORE)->toHtml();

    expect($triggerHtml)
        ->toContain('ft-trigger')
        ->toContain('fi-icon')
        ->toContain('<svg');
});

it('renders the sidebar restore button next to the avatar (full-layout only by default) and binds the configurable shortcut globally in the drawer', function (): void {
    $panel = Panel::make()
        ->id('shortcut-custom')
        ->path('shortcut-custom')
        ->plugin(
            FilamentTweakPlugin::make()->sidebarShortcut('k'),
        );

    $panel->register();
    $panel->boot();

    $topbarStartHtml = FilamentView::renderHook(PanelsRenderHook::TOPBAR_START)->toHtml();
    $userMenuBeforeHtml = FilamentView::renderHook(PanelsRenderHook::USER_MENU_BEFORE)->toHtml();
    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($topbarStartHtml)->toBe('')
        ->and($userMenuBeforeHtml)
        ->toContain('fi-icon-btn')
        ->toContain('ft-sidebar-restore')
        ->toContain('ft-sidebar-restore-full-only')
        ->toContain('ft-toggle-sidebar')
        ->toContain('Ctrl+K')
        ->and($drawerHtml)
        ->toContain('isContentEditable')
        ->toContain("'k'");
});

it('can show the sidebar toggle button always and reposition it on any render hook', function (): void {
    $panel = Panel::make()
        ->id('sidebar-toggle-always')
        ->path('sidebar-toggle-always')
        ->plugin(
            FilamentTweakPlugin::make()
                ->sidebarToggle(true, onlyInFullLayout: false)
                ->sidebarToggleRenderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE),
        );

    $panel->register();
    $panel->boot();

    $hookHtml = FilamentView::renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE)->toHtml();

    expect($hookHtml)
        ->toContain('ft-sidebar-restore')
        ->toContain('ft-sidebar-restore-always')
        ->not->toContain('ft-sidebar-restore-full-only');
});

it('can disable the sidebar keyboard shortcut while keeping the restore button', function (): void {
    $panel = Panel::make()
        ->id('shortcut-off')
        ->path('shortcut-off')
        ->plugin(
            FilamentTweakPlugin::make()->sidebarShortcut(null),
        );

    $panel->register();
    $panel->boot();

    $userMenuBeforeHtml = FilamentView::renderHook(PanelsRenderHook::USER_MENU_BEFORE)->toHtml();
    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($userMenuBeforeHtml)->toContain('ft-sidebar-restore')
        ->and($drawerHtml)->not->toContain('x-on:keydown.window');
});

it('keeps the Ctrl+B keyboard shortcut working even when the sidebar toggle button is disabled', function (): void {
    $panel = Panel::make()
        ->id('sidebar-toggle-off')
        ->path('sidebar-toggle-off')
        ->plugin(
            FilamentTweakPlugin::make()->sidebarToggle(false),
        );

    $panel->register();
    $panel->boot();

    $userMenuBeforeHtml = FilamentView::renderHook(PanelsRenderHook::USER_MENU_BEFORE)->toHtml();
    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($userMenuBeforeHtml)->not->toContain('ft-sidebar-restore')
        ->and($drawerHtml)->toContain('x-on:keydown.window');
});

it('renders all drawer sections, swatches, pills, Filament danger reset button, focus trap, and SPA cleanup', function (): void {
    $plugin = FilamentTweakPlugin::make();

    $panel = Panel::make()
        ->id('drawer-sections')
        ->path('drawer-sections')
        ->plugin($plugin);

    $panel->register();
    $panel->boot();

    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($drawerHtml)
        ->toContain((string) Js::from('filament-tweak-preferences:drawer-sections'))
        ->toContain('x-trap.noscroll="open"')
        ->toContain('x-on:theme-changed.window="onExternalThemeChanged($event.detail)"')
        ->toContain('x-on:ft-prefs-updated.window="updatePrefs($event.detail)"')
        ->toContain('x-on:ft-toggle-sidebar.window="toggleSidebar()"')
        ->toContain('destroy()')
        ->toContain('applyPalette(')
        ->toContain('applyFont()')
        ->toContain('applyPreset(')
        ->toContain('ft-tabs')
        ->toContain('ft-presets')
        ->toContain('Theme Settings')
        ->toContain('Accent Color')
        ->toContain('Surface')
        ->toContain('Font Family')
        ->toContain('Topbar')
        ->toContain('ft-swatches')
        ->toContain("set('color', 'indigo')")
        ->toContain("set('gray', 'slate')")
        ->toContain("set('font', 'inter')")
        ->toContain("set('topbar', 'glass')")
        ->toContain("set('topbar', 'floating')")
        ->toContain("set('density', 'compact')")
        ->toContain("set('density', 'comfortable')")
        ->toContain("set('radius', 'none')")
        ->toContain("set('radius', 'xl')")
        ->toContain("set('width', 'full')")
        ->toContain("set('fontScale', 'sm')")
        ->toContain("set('fontScale', 'lg')")
        ->toContain('fi-btn')
        ->toContain('fi-color-danger')
        ->toContain('ft-reset-btn')
        ->toContain('resetAll()')
        ->not->toContain('ft-copy-btn');

    // Verify x-data attribute on root div is never prematurely terminated by an unescaped double quote
    expect(preg_match('/<div\s+x-data="([^"]+)"/s', $drawerHtml, $matches))->toBe(1)
        ->and($matches[1])->toContain('applyFont()')
        ->and($matches[1])->toContain('apply()');
});

it('renders the copy PHP config button only when copyConfig is enabled', function (): void {
    $panel = Panel::make()
        ->id('copy-config-panel')
        ->path('copy-config-panel')
        ->plugin(
            FilamentTweakPlugin::make()->copyConfig(fn (): bool => true),
        );

    $panel->register();
    $panel->boot();

    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($drawerHtml)
        ->toContain('ft-copy-btn')
        ->toContain('copyPhpConfig()')
        ->toContain('Copy PHP config');
});

it('hides the tab bar when only one tab has visible sections', function (): void {
    $panel = Panel::make()
        ->id('single-tab-panel')
        ->path('single-tab-panel')
        ->plugin(
            FilamentTweakPlugin::make()
                ->presets(false)
                ->theme(false)
                ->colors(false)
                ->grayColors(false)
                ->radius(false)
                ->fonts(false)
                ->fontScale(false),
        );

    $panel->register();
    $panel->boot();

    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($drawerHtml)
        ->not->toContain('role="tablist"')
        ->toContain("tab: 'layout'");
});

it('allows disabling individual drawer sections', function (): void {
    $panel = Panel::make()
        ->id('disabled-sections')
        ->path('disabled-sections')
        ->plugin(
            FilamentTweakPlugin::make()
                ->presets(false)
                ->theme(false)
                ->colors(false)
                ->grayColors(false)
                ->fonts(false)
                ->sidebar(false)
                ->topbarStyle(false)
                ->layout(false)
                ->density(false)
                ->radius(false)
                ->contentWidth(false)
                ->fontScale(false)
                ->allowRtl(false),
        );

    $panel->register();
    $panel->boot();

    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($drawerHtml)
        ->not->toContain('ft-presets')
        ->not->toContain("setTheme('light')")
        ->not->toContain('ft-swatches')
        ->not->toContain("set('font', 'inter')")
        ->not->toContain("set('sidebar', 'inset')")
        ->not->toContain("set('topbar', 'glass')")
        ->not->toContain("set('layout', 'compact')")
        ->not->toContain("set('density', 'compact')")
        ->not->toContain("set('radius', 'lg')")
        ->not->toContain("set('width', 'full')")
        ->not->toContain("set('fontScale', 'lg')")
        ->not->toContain("set('dir', 'rtl')");
});

it('filters sidebar variants in the drawer and hides the section when fewer than two variants are enabled', function (): void {
    $panel = Panel::make()
        ->id('filtered-sidebar')
        ->path('filtered-sidebar')
        ->plugin(
            FilamentTweakPlugin::make()->sidebarVariants(['default', 'floating']),
        );

    $panel->register();
    $panel->boot();

    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($drawerHtml)
        ->toContain("set('sidebar', 'default')")
        ->toContain("set('sidebar', 'floating')")
        ->not->toContain("set('sidebar', 'inset')");
});

it('hides the sidebar section when only one sidebar variant is configured', function (): void {
    $panel = Panel::make()
        ->id('single-sidebar')
        ->path('single-sidebar')
        ->plugin(
            FilamentTweakPlugin::make()->sidebarVariants(['default']),
        );

    $panel->register();
    $panel->boot();

    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($drawerHtml)
        ->not->toContain("set('sidebar', 'default')")
        ->not->toContain("set('sidebar', 'inset')")
        ->not->toContain("set('sidebar', 'floating')");
});

it('hides the theme section when panel dark mode is disabled or forced', function (bool $darkMode, bool $forced): void {
    $panel = Panel::make()
        ->id('theme-check')
        ->path('theme-check')
        ->darkMode($darkMode, isForced: $forced)
        ->plugin(FilamentTweakPlugin::make());

    $panel->register();
    $panel->boot();

    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($drawerHtml)
        ->not->toContain("setTheme('light')")
        ->not->toContain("setTheme('dark')");
})->with([
    'dark mode disabled' => [false, false],
    'dark mode forced' => [true, true],
]);

it('supports English, French, and Arabic translations for all sections', function (string $locale, string $expectedTitle, string $expectedColorLabel, string $expectedDensityLabel, string $expectedReset): void {
    app()->setLocale($locale);

    $panel = Panel::make()
        ->id("locale-{$locale}")
        ->path("locale-{$locale}")
        ->plugin(FilamentTweakPlugin::make());

    $panel->register();
    $panel->boot();

    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($drawerHtml)
        ->toContain($expectedTitle)
        ->toContain($expectedColorLabel)
        ->toContain($expectedDensityLabel)
        ->toContain($expectedReset);
})->with([
    'English' => ['en', 'Theme Settings', 'Accent Color', 'Density', 'Reset'],
    'French' => ['fr', 'Paramètres du thème', 'Couleur d&#039;accent', 'Densité', 'Réinitialiser'],
    'Arabic' => ['ar', 'إعدادات المظهر', 'اللون الأساسي', 'الكثافة', 'إعادة تعيين'],
]);

it('registers the plugin stylesheet asset', function (): void {
    $styles = FilamentAsset::getStyles(['walid1508/filament-tweak']);

    expect($styles)->toHaveCount(1)
        ->and($styles[0]->getId())->toBe('filament-tweak-styles');
});

it('enables only selected features via only() while preserving custom palettes', function (): void {
    $plugin = FilamentTweakPlugin::make()
        ->colors(['brand' => '#6366f1'])
        ->only([TweakFeature::Theme, 'colors', 'sidebar']);

    $config = $plugin->getConfig();

    expect($config['sections'])->toBe([
        'presets' => false,
        'theme' => true,
        'colors' => true,
        'grayColors' => false,
        'fonts' => false,
        'fontScale' => false,
        'radius' => false,
        'sidebar' => true,
        'topbar' => false,
        'layout' => false,
        'density' => false,
        'contentWidth' => false,
    ])
        ->and($config['allowRtl'])->toBeFalse()
        ->and(array_keys($config['colors']))->toBe(['brand']);

    $panel = Panel::make()
        ->id('only-panel')
        ->path('only-panel')
        ->plugin($plugin);

    $panel->register();
    $panel->boot();

    expect(FilamentView::renderHook(PanelsRenderHook::USER_MENU_BEFORE)->toHtml())
        ->not->toContain('ft-sidebar-restore');
});

it('disables specific features via except() with enum or string aliases', function (): void {
    $plugin = FilamentTweakPlugin::make()
        ->except([TweakFeature::Presets, 'fonts', 'gray', 'direction', 'width']);

    $config = $plugin->getConfig();

    expect($config['sections']['presets'])->toBeFalse()
        ->and($config['sections']['fonts'])->toBeFalse()
        ->and($config['sections']['grayColors'])->toBeFalse()
        ->and($config['sections']['contentWidth'])->toBeFalse()
        ->and($config['allowRtl'])->toBeFalse()
        ->and($config['sections']['theme'])->toBeTrue()
        ->and($config['sections']['colors'])->toBeTrue()
        ->and($config['sections']['sidebar'])->toBeTrue()
        ->and($config['sections']['topbar'])->toBeTrue()
        ->and($config['sections']['layout'])->toBeTrue()
        ->and($config['sections']['density'])->toBeTrue()
        ->and($config['sections']['radius'])->toBeTrue()
        ->and($config['sections']['fontScale'])->toBeTrue();
});

it('merges custom colors, gray surfaces, fonts, and presets onto defaults via merge flag and add helpers', function (): void {
    $plugin = FilamentTweakPlugin::make()
        ->addColor('brand', '#ec4899')
        ->colors(['cyan' => Color::Cyan], merge: true)
        ->addGrayColor('warm', '#78716c')
        ->addFont('poppins', "'Poppins', sans-serif", 'Poppins', 'https://fonts.googleapis.com/css2?family=Poppins&display=swap')
        ->addPreset('minimal', ['sidebar' => 'inset', 'radius' => 'none'], 'Minimal');

    $config = $plugin->getConfig();

    expect(array_keys($config['colors']))->toBe(['amber', 'indigo', 'blue', 'emerald', 'rose', 'violet', 'brand', 'cyan'])
        ->and(array_keys($config['grayColors']))->toBe(['zinc', 'slate', 'gray', 'neutral', 'stone', 'warm'])
        ->and(array_keys($config['fonts']))->toBe(['inter', 'jakarta', 'geist', 'mono', 'poppins'])
        ->and($config['fonts']['poppins'])->toBe([
            'label' => 'Poppins',
            'family' => "'Poppins', sans-serif",
            'url' => 'https://fonts.googleapis.com/css2?family=Poppins&display=swap',
        ])
        ->and(array_keys($config['presets']))->toBe(['classic', 'modern', 'pro', 'soft', 'minimal'])
        ->and($config['presets']['minimal'])->toBe([
            'label' => 'Minimal',
            'prefs' => ['sidebar' => 'inset', 'radius' => 'none'],
        ]);
});

it('includes the Vite CSP nonce on the head script tag when configured', function (): void {
    Vite::useCspNonce('test-csp-nonce-123');

    $panel = Panel::make()
        ->id('csp-nonce-panel')
        ->path('csp-nonce-panel')
        ->plugin(FilamentTweakPlugin::make());

    $panel->register();
    $panel->boot();

    $headHtml = FilamentView::renderHook(PanelsRenderHook::HEAD_START)->toHtml();

    expect($headHtml)->toContain('<script nonce="test-csp-nonce-123">');
});

it('detects forced dark mode across both newer isDarkModeForced and legacy hasDarkModeForced panel APIs', function (): void {
    $plugin = FilamentTweakPlugin::make();
    $method = new ReflectionMethod($plugin, 'isPanelDarkModeForced');

    $newerForced = new class
    {
        public function isDarkModeForced(): bool
        {
            return true;
        }
    };

    $legacyForced = new class
    {
        public function hasDarkModeForced(): bool
        {
            return true;
        }
    };

    $legacyNotForced = new class
    {
        public function hasDarkModeForced(): bool
        {
            return false;
        }
    };

    expect($method->invoke($plugin, $newerForced))->toBeTrue()
        ->and($method->invoke($plugin, $legacyForced))->toBeTrue()
        ->and($method->invoke($plugin, $legacyNotForced))->toBeFalse()
        ->and($method->invoke($plugin, new stdClass))->toBeFalse();
});

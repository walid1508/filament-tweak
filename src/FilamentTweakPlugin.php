<?php

declare(strict_types=1);

namespace Walid1508\FilamentTweak;

use BackedEnum;
use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Walid1508\FilamentTweak\Enums\TriggerPosition;
use Walid1508\FilamentTweak\Enums\TweakFeature;
use Walid1508\FilamentTweak\Http\Controllers\PreferencesController;
use Walid1508\FilamentTweak\Models\FilamentTweakPreference;

class FilamentTweakPlugin implements Plugin
{
    /** @var array<int, string> */
    protected array $sidebarVariants = ['default', 'inset', 'floating'];

    /** @var array<int, string> */
    protected array $topbarStyles = ['default', 'glass', 'floating'];

    /** @var array<int, string> */
    protected array $densities = ['compact', 'default', 'comfortable'];

    /** @var array<int, string> */
    protected array $radii = ['none', 'sm', 'md', 'lg', 'xl'];

    /** @var array<int, string> */
    protected array $contentWidths = ['default', 'full'];

    /** @var array<int, string> */
    protected array $fontScales = ['sm', 'md', 'lg'];

    protected bool | Closure $visible = true;

    protected bool | Closure $copyConfig = false;

    protected bool $showTheme = true;

    protected bool $showSidebar = true;

    protected bool $showTopbarStyle = true;

    protected bool $showLayout = true;

    protected bool $showDensity = true;

    protected bool $showRadius = true;

    protected bool $showContentWidth = true;

    protected bool $showFontScale = true;

    protected bool $allowRtl = true;

    /** @var array<string, array<int | string, string | int> | string> | bool */
    protected array | bool $colors = true;

    /** @var array<string, array<int | string, string | int> | string> */
    protected array $extraColors = [];

    /** @var array<string, array<int | string, string | int> | string> | bool */
    protected array | bool $grayColors = true;

    /** @var array<string, array<int | string, string | int> | string> */
    protected array $extraGrayColors = [];

    /** @var array<string, array{label?: string, family: string, url?: string | null}> | bool */
    protected array | bool $fonts = true;

    /** @var array<string, array{label?: string, family: string, url?: string | null}> */
    protected array $extraFonts = [];

    /** @var array<string, array{label?: string, prefs: array<string, string>}> | bool */
    protected array | bool $presets = true;

    /** @var array<string, array{label?: string, prefs: array<string, string>}> */
    protected array $extraPresets = [];

    /** @var array<string, array<int | string, string | int>> | null */
    protected ?array $resolvedColors = null;

    /** @var array<string, array<int | string, string | int>> | null */
    protected ?array $resolvedGrayColors = null;

    /** @var array<string, array<string, string> | null> */
    protected array $resolvedUserPreferences = [];

    protected TriggerPosition | string $triggerPosition = TriggerPosition::Topbar;

    protected string | BackedEnum | null $icon = null;

    protected string $defaultSidebarVariant = 'default';

    protected string $defaultTopbarStyle = 'default';

    protected string $defaultLayout = 'default';

    protected string $defaultDirection = 'ltr';

    protected string $defaultDensity = 'default';

    protected string $defaultRadius = 'md';

    protected string $defaultContentWidth = 'default';

    protected string $defaultFontScale = 'md';

    protected string $defaultFont = 'default';

    protected string $defaultColor = 'default';

    protected string $defaultGray = 'default';

    protected bool $sidebarToggle = true;

    protected bool $sidebarToggleOnlyInFullLayout = true;

    protected string $sidebarToggleRenderHook = PanelsRenderHook::USER_MENU_BEFORE;

    protected ?string $sidebarShortcut = 'b';

    protected bool $persistInDatabase = false;

    public function getId(): string
    {
        return 'filament-tweak';
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(static::class)->getId());

        return $plugin;
    }

    public function visible(bool | Closure $condition = true): static
    {
        $this->visible = $condition;

        return $this;
    }

    public function isVisible(): bool
    {
        if ($this->visible instanceof Closure) {
            return (bool) app()->call($this->visible);
        }

        return $this->visible;
    }

    public function copyConfig(bool | Closure $condition = true): static
    {
        $this->copyConfig = $condition;

        return $this;
    }

    public function canCopyConfig(): bool
    {
        if ($this->copyConfig instanceof Closure) {
            return (bool) app()->call($this->copyConfig);
        }

        return $this->copyConfig;
    }

    /**
     * Enable only the specified features and disable all others.
     *
     * @param  array<int, TweakFeature | string>  $features
     */
    public function only(array $features): static
    {
        $enabled = [];

        foreach ($features as $feature) {
            $resolved = TweakFeature::resolve($feature);

            if ($resolved instanceof TweakFeature) {
                $enabled[$resolved->value] = true;
            }
        }

        foreach (TweakFeature::cases() as $case) {
            $this->toggleFeature($case, isset($enabled[$case->value]));
        }

        return $this;
    }

    /**
     * Disable the specified features while keeping all others as configured.
     *
     * @param  array<int, TweakFeature | string>  $features
     */
    public function except(array $features): static
    {
        foreach ($features as $feature) {
            $resolved = TweakFeature::resolve($feature);

            if ($resolved instanceof TweakFeature) {
                $this->toggleFeature($resolved, false);
            }
        }

        return $this;
    }

    public function theme(bool $condition = true): static
    {
        $this->showTheme = $condition;

        return $this;
    }

    public function sidebar(bool $condition = true): static
    {
        $this->showSidebar = $condition;

        return $this;
    }

    public function topbarStyle(bool $condition = true): static
    {
        $this->showTopbarStyle = $condition;

        return $this;
    }

    public function layout(bool $condition = true): static
    {
        $this->showLayout = $condition;

        return $this;
    }

    public function density(bool $condition = true): static
    {
        $this->showDensity = $condition;

        return $this;
    }

    public function radius(bool $condition = true): static
    {
        $this->showRadius = $condition;

        return $this;
    }

    public function contentWidth(bool $condition = true): static
    {
        $this->showContentWidth = $condition;

        return $this;
    }

    public function fontScale(bool $condition = true): static
    {
        $this->showFontScale = $condition;

        return $this;
    }

    /**
     * @param  array<string, array<int | string, string | int> | string> | bool  $colors
     */
    public function colors(array | bool $colors = true, bool $merge = false): static
    {
        if ($merge && is_array($colors)) {
            if ($this->colors === false) {
                $this->colors = true;
            }

            $this->extraColors = [...$this->extraColors, ...$colors];
        } else {
            $this->colors = $colors;
            $this->extraColors = [];
        }

        $this->resolvedColors = null;

        return $this;
    }

    /**
     * @param  array<int | string, string | int> | string  $color
     */
    public function addColor(string $name, array | string $color): static
    {
        return $this->colors([$name => $color], merge: true);
    }

    /**
     * @return array<string, array<int | string, string | int>>
     */
    public function getColors(): array
    {
        if ($this->resolvedColors !== null) {
            return $this->resolvedColors;
        }

        if ($this->colors === false) {
            return $this->resolvedColors = [];
        }

        $baseColors = is_array($this->colors) ? $this->colors : [
            'amber' => Color::Amber,
            'indigo' => Color::Indigo,
            'blue' => Color::Blue,
            'emerald' => Color::Emerald,
            'rose' => Color::Rose,
            'violet' => Color::Violet,
        ];

        return $this->resolvedColors = $this->resolvePalettes([...$baseColors, ...$this->extraColors]);
    }

    /**
     * @param  array<string, array<int | string, string | int> | string> | bool  $colors
     */
    public function grayColors(array | bool $colors = true, bool $merge = false): static
    {
        if ($merge && is_array($colors)) {
            if ($this->grayColors === false) {
                $this->grayColors = true;
            }

            $this->extraGrayColors = [...$this->extraGrayColors, ...$colors];
        } else {
            $this->grayColors = $colors;
            $this->extraGrayColors = [];
        }

        $this->resolvedGrayColors = null;

        return $this;
    }

    /**
     * @param  array<int | string, string | int> | string  $color
     */
    public function addGrayColor(string $name, array | string $color): static
    {
        return $this->grayColors([$name => $color], merge: true);
    }

    /**
     * @return array<string, array<int | string, string | int>>
     */
    public function getGrayColors(): array
    {
        if ($this->resolvedGrayColors !== null) {
            return $this->resolvedGrayColors;
        }

        if ($this->grayColors === false) {
            return $this->resolvedGrayColors = [];
        }

        $baseColors = is_array($this->grayColors) ? $this->grayColors : [
            'zinc' => Color::Zinc,
            'slate' => Color::Slate,
            'gray' => Color::Gray,
            'neutral' => Color::Neutral,
            'stone' => Color::Stone,
        ];

        return $this->resolvedGrayColors = $this->resolvePalettes([...$baseColors, ...$this->extraGrayColors]);
    }

    /**
     * @param  array<string, array{label?: string, family: string, url?: string | null}> | bool  $fonts
     */
    public function fonts(array | bool $fonts = true, bool $merge = false): static
    {
        if ($merge && is_array($fonts)) {
            if ($this->fonts === false) {
                $this->fonts = true;
            }

            $this->extraFonts = [...$this->extraFonts, ...$fonts];
        } else {
            $this->fonts = $fonts;
            $this->extraFonts = [];
        }

        return $this;
    }

    public function addFont(string $name, string $family, ?string $label = null, ?string $url = null): static
    {
        return $this->fonts([
            $name => [
                'label' => $label ?? ucfirst($name),
                'family' => $family,
                'url' => $url,
            ],
        ], merge: true);
    }

    /**
     * @return array<string, array{label: string, family: string, url: ?string}>
     */
    public function getFonts(): array
    {
        if ($this->fonts === false) {
            return [];
        }

        $baseFonts = is_array($this->fonts) ? $this->fonts : [
            'inter' => [
                'label' => 'Inter',
                'family' => "'Inter', ui-sans-serif, system-ui, sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap',
            ],
            'jakarta' => [
                'label' => 'Jakarta',
                'family' => "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
            ],
            'geist' => [
                'label' => 'Geist',
                'family' => "'Geist', ui-sans-serif, system-ui, sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&display=swap',
            ],
            'mono' => [
                'label' => 'Mono',
                'family' => "'JetBrains Mono', ui-monospace, SFMono-Regular, monospace",
                'url' => 'https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&display=swap',
            ],
        ];

        $resolved = [];

        foreach ([...$baseFonts, ...$this->extraFonts] as $key => $font) {
            $resolved[$key] = [
                'label' => $font['label'] ?? ucfirst($key),
                'family' => $font['family'],
                'url' => $font['url'] ?? null,
            ];
        }

        return $resolved;
    }

    /**
     * @param  array<string, array{label?: string, prefs: array<string, string>}> | bool  $presets
     */
    public function presets(array | bool $presets = true, bool $merge = false): static
    {
        if ($merge && is_array($presets)) {
            if ($this->presets === false) {
                $this->presets = true;
            }

            $this->extraPresets = [...$this->extraPresets, ...$presets];
        } else {
            $this->presets = $presets;
            $this->extraPresets = [];
        }

        return $this;
    }

    /**
     * @param  array<string, string>  $prefs
     */
    public function addPreset(string $name, array $prefs, ?string $label = null): static
    {
        return $this->presets([
            $name => [
                'label' => $label ?? ucfirst($name),
                'prefs' => $prefs,
            ],
        ], merge: true);
    }

    /**
     * @return array<string, array{label: string, prefs: array<string, string>}>
     */
    public function getPresets(): array
    {
        if ($this->presets === false) {
            return [];
        }

        $basePresets = is_array($this->presets) ? $this->presets : [
            'classic' => [
                'label' => __('filament-tweak::tweak.sections.presets.options.classic'),
                'prefs' => [
                    'sidebar' => 'default',
                    'topbar' => 'default',
                    'layout' => 'default',
                    'density' => 'default',
                    'radius' => 'md',
                    'width' => 'default',
                    'gray' => 'default',
                ],
            ],
            'modern' => [
                'label' => __('filament-tweak::tweak.sections.presets.options.modern'),
                'prefs' => [
                    'sidebar' => 'floating',
                    'topbar' => 'glass',
                    'layout' => 'default',
                    'density' => 'default',
                    'radius' => 'lg',
                    'width' => 'default',
                    'gray' => 'slate',
                ],
            ],
            'pro' => [
                'label' => __('filament-tweak::tweak.sections.presets.options.pro'),
                'prefs' => [
                    'sidebar' => 'inset',
                    'topbar' => 'default',
                    'layout' => 'compact',
                    'density' => 'compact',
                    'radius' => 'sm',
                    'width' => 'full',
                    'gray' => 'zinc',
                ],
            ],
            'soft' => [
                'label' => __('filament-tweak::tweak.sections.presets.options.soft'),
                'prefs' => [
                    'sidebar' => 'floating',
                    'topbar' => 'floating',
                    'layout' => 'default',
                    'density' => 'comfortable',
                    'radius' => 'xl',
                    'width' => 'default',
                    'gray' => 'stone',
                ],
            ],
        ];

        $resolved = [];

        foreach ([...$basePresets, ...$this->extraPresets] as $key => $preset) {
            $resolved[$key] = [
                'label' => $preset['label'] ?? ucfirst($key),
                'prefs' => $preset['prefs'],
            ];
        }

        return $resolved;
    }

    /**
     * @param  array<int, string>  $variants
     */
    public function sidebarVariants(array $variants): static
    {
        $this->sidebarVariants = array_values($variants);

        return $this;
    }

    /**
     * @return array<int, string>
     */
    public function getSidebarVariants(): array
    {
        return $this->sidebarVariants;
    }

    public function allowRtl(bool $condition = true): static
    {
        $this->allowRtl = $condition;

        return $this;
    }

    public function allowsRtl(): bool
    {
        return $this->allowRtl;
    }

    public function triggerPosition(TriggerPosition | string $position): static
    {
        $this->triggerPosition = is_string($position)
            ? (TriggerPosition::tryFrom($position) ?? $position)
            : $position;

        return $this;
    }

    public function triggerRenderHook(string $renderHook): static
    {
        $this->triggerPosition = $renderHook;

        return $this;
    }

    public function getTriggerPosition(): TriggerPosition | string
    {
        return $this->triggerPosition;
    }

    public function getTriggerRenderHook(): string
    {
        if ($this->triggerPosition instanceof TriggerPosition) {
            return $this->triggerPosition->getRenderHook();
        }

        return $this->triggerPosition;
    }

    public function getTriggerCssClass(): string
    {
        if ($this->triggerPosition instanceof TriggerPosition) {
            return $this->triggerPosition->getCssClass();
        }

        return 'ft-trigger-topbar';
    }

    public function icon(string | BackedEnum | null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function getIcon(): string | BackedEnum | null
    {
        return $this->icon;
    }

    public function sidebarToggle(bool $condition = true, bool $onlyInFullLayout = true): static
    {
        $this->sidebarToggle = $condition;
        $this->sidebarToggleOnlyInFullLayout = $onlyInFullLayout;

        return $this;
    }

    public function sidebarToggleRenderHook(string $renderHook): static
    {
        $this->sidebarToggleRenderHook = $renderHook;

        return $this;
    }

    public function getSidebarToggleRenderHook(): string
    {
        return $this->sidebarToggleRenderHook;
    }

    public function sidebarShortcut(?string $key = 'b'): static
    {
        $this->sidebarShortcut = $key !== null ? strtolower(trim($key)) : null;

        if ($this->sidebarShortcut === '') {
            $this->sidebarShortcut = null;
        }

        return $this;
    }

    public function getSidebarShortcut(): ?string
    {
        return $this->sidebarShortcut;
    }

    public function persistInDatabase(bool $condition = true): static
    {
        $this->persistInDatabase = $condition;

        return $this;
    }

    /**
     * @return array<string, string>|null
     */
    public function getUserPreferences(Panel $panel): ?array
    {
        if (! $this->persistInDatabase) {
            return null;
        }

        $user = $panel->auth()->user();

        if (! $user instanceof Model) {
            return null;
        }

        $cacheKey = "{$panel->getId()}:{$user->getMorphClass()}:{$user->getKey()}";

        if (array_key_exists($cacheKey, $this->resolvedUserPreferences)) {
            return $this->resolvedUserPreferences[$cacheKey];
        }

        /** @var FilamentTweakPreference|null $record */
        $record = FilamentTweakPreference::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->where('panel_id', $panel->getId())
            ->first();

        return $this->resolvedUserPreferences[$cacheKey] = $record?->preferences;
    }

    public function defaults(
        ?string $sidebarVariant = null,
        ?string $layout = null,
        ?string $direction = null,
        ?string $density = null,
        ?string $radius = null,
        ?string $contentWidth = null,
        ?string $fontScale = null,
        ?string $color = null,
        ?string $gray = null,
        ?string $topbar = null,
        ?string $font = null,
    ): static {
        if ($sidebarVariant !== null) {
            $this->defaultSidebarVariant = $sidebarVariant;
        }

        if ($layout !== null) {
            $this->defaultLayout = $layout;
        }

        if ($direction !== null) {
            $this->defaultDirection = $direction;
        }

        if ($density !== null) {
            $this->defaultDensity = $density;
        }

        if ($radius !== null) {
            $this->defaultRadius = $radius;
        }

        if ($contentWidth !== null) {
            $this->defaultContentWidth = $contentWidth;
        }

        if ($fontScale !== null) {
            $this->defaultFontScale = $fontScale;
        }

        if ($color !== null) {
            $this->defaultColor = $color;
        }

        if ($gray !== null) {
            $this->defaultGray = $gray;
        }

        if ($topbar !== null) {
            $this->defaultTopbarStyle = $topbar;
        }

        if ($font !== null) {
            $this->defaultFont = $font;
        }

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $colors = $this->getColors();
        $grayColors = $this->getGrayColors();
        $fonts = $this->getFonts();
        $presets = $this->getPresets();

        return [
            'sidebarVariants' => $this->sidebarVariants,
            'topbarStyles' => $this->topbarStyles,
            'densities' => $this->densities,
            'radii' => $this->radii,
            'contentWidths' => $this->contentWidths,
            'fontScales' => $this->fontScales,
            'colors' => $colors,
            'grayColors' => $grayColors,
            'fonts' => $fonts,
            'presets' => $presets,
            'allowRtl' => $this->allowRtl,
            'copyConfig' => $this->canCopyConfig(),
            'sections' => [
                'presets' => $presets !== [],
                'theme' => $this->showTheme,
                'colors' => $colors !== [],
                'grayColors' => $grayColors !== [],
                'fonts' => $fonts !== [],
                'fontScale' => $this->showFontScale,
                'radius' => $this->showRadius,
                'sidebar' => $this->showSidebar,
                'topbar' => $this->showTopbarStyle,
                'layout' => $this->showLayout,
                'density' => $this->showDensity,
                'contentWidth' => $this->showContentWidth,
            ],
            'triggerPosition' => $this->triggerPosition instanceof TriggerPosition
                ? $this->triggerPosition->value
                : $this->triggerPosition,
            'defaults' => [
                'sidebar' => $this->defaultSidebarVariant,
                'topbar' => $this->defaultTopbarStyle,
                'layout' => $this->defaultLayout,
                'dir' => $this->defaultDirection,
                'density' => $this->defaultDensity,
                'radius' => $this->defaultRadius,
                'width' => $this->defaultContentWidth,
                'fontScale' => $this->defaultFontScale,
                'font' => $this->defaultFont,
                'color' => $this->defaultColor,
                'gray' => $this->defaultGray,
            ],
        ];
    }

    public function register(Panel $panel): void
    {
        $storageKey = "filament-tweak-preferences:{$panel->getId()}";

        if ($this->persistInDatabase) {
            $panel->authenticatedRoutes(function (): void {
                Route::post('/filament-tweak/preferences', [PreferencesController::class, 'update'])
                    ->name('filament-tweak.preferences.update');
            });
        }

        $panel->renderHook(
            PanelsRenderHook::HEAD_START,
            function () use ($panel, $storageKey): View {
                $isVisible = $this->isVisible();

                return view('filament-tweak::head-script', [
                    'storageKey' => $storageKey,
                    'defaults' => $this->getConfig()['defaults'],
                    'colors' => $this->getColors(),
                    'grayColors' => $this->getGrayColors(),
                    'fonts' => $this->getFonts(),
                    'allowRtl' => $this->allowRtl,
                    'useSavedPreferences' => $isVisible,
                    'savedPrefs' => $isVisible ? $this->getUserPreferences($panel) : null,
                ]);
            },
        );

        if ($this->sidebarToggle && $this->showLayout) {
            $panel->renderHook(
                $this->sidebarToggleRenderHook,
                fn (): View | string => $this->isVisible()
                    ? view('filament-tweak::sidebar-trigger', [
                        'shortcut' => $this->sidebarShortcut,
                        'onlyInFullLayout' => $this->sidebarToggleOnlyInFullLayout,
                    ])
                    : '',
            );
        }

        $panel->renderHook(
            $this->getTriggerRenderHook(),
            fn (): View | string => $this->isVisible()
                ? view('filament-tweak::trigger', [
                    'triggerClass' => $this->getTriggerCssClass(),
                    'icon' => $this->icon,
                ])
                : '',
        );

        $panel->renderHook(
            PanelsRenderHook::BODY_END,
            fn (): View | string => $this->isVisible()
                ? view('filament-tweak::drawer', [
                    'storageKey' => $storageKey,
                    'config' => $this->getConfig(),
                    'showTheme' => $this->showTheme && $panel->hasDarkMode() && (! $this->isPanelDarkModeForced($panel)),
                    'shortcut' => $this->sidebarShortcut,
                    'savedPrefs' => $this->getUserPreferences($panel),
                    'saveUrl' => $this->getSaveUrl($panel),
                ])
                : '',
        );
    }

    public function boot(Panel $panel): void {}

    protected function getSaveUrl(Panel $panel): ?string
    {
        if (! $this->persistInDatabase) {
            return null;
        }

        if (! $panel->auth()->check()) {
            return null;
        }

        $routeName = $panel->generateRouteName('filament-tweak.preferences.update');

        if (! Route::has($routeName)) {
            return null;
        }

        return route($routeName);
    }

    protected function isPanelDarkModeForced(object $panel): bool
    {
        if (method_exists($panel, 'isDarkModeForced')) {
            return (bool) $panel->isDarkModeForced();
        }

        if (method_exists($panel, 'hasDarkModeForced')) {
            return (bool) $panel->hasDarkModeForced();
        }

        return false;
    }

    protected function toggleFeature(TweakFeature $feature, bool $enabled): void
    {
        match ($feature) {
            TweakFeature::Presets => $enabled ? ($this->presets === false ? $this->presets(true) : null) : $this->presets(false),
            TweakFeature::Theme => $this->theme($enabled),
            TweakFeature::Colors => $enabled ? ($this->colors === false ? $this->colors(true) : null) : $this->colors(false),
            TweakFeature::Gray => $enabled ? ($this->grayColors === false ? $this->grayColors(true) : null) : $this->grayColors(false),
            TweakFeature::Radius => $this->radius($enabled),
            TweakFeature::Fonts => $enabled ? ($this->fonts === false ? $this->fonts(true) : null) : $this->fonts(false),
            TweakFeature::FontScale => $this->fontScale($enabled),
            TweakFeature::Sidebar => $this->sidebar($enabled),
            TweakFeature::Topbar => $this->topbarStyle($enabled),
            TweakFeature::Layout => $this->layout($enabled),
            TweakFeature::Density => $this->density($enabled),
            TweakFeature::ContentWidth => $this->contentWidth($enabled),
            TweakFeature::Rtl => $this->allowRtl($enabled),
            TweakFeature::SidebarToggle => $this->sidebarToggle($enabled),
        };
    }

    /**
     * @param  array<string, array<int | string, string | int> | string>  $rawColors
     * @return array<string, array<int | string, string | int>>
     */
    protected function resolvePalettes(array $rawColors): array
    {
        $resolved = [];

        foreach ($rawColors as $name => $palette) {
            if (is_string($palette)) {
                $resolved[$name] = Color::generatePalette($palette);
            } else {
                $resolved[$name] = array_map(
                    fn (string | int $shade): string | int => is_string($shade) ? Color::convertToOklch($shade) : $shade,
                    $palette,
                );
            }
        }

        return $resolved;
    }
}

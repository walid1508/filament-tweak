@php
    $sidebarVariants = $config['sidebarVariants'] ?? ['default', 'inset', 'floating'];
    $colors = $config['colors'] ?? [];
    $grayColors = $config['grayColors'] ?? [];
    $fonts = $config['fonts'] ?? [];
    $presets = $config['presets'] ?? [];
    $sections = $config['sections'] ?? [];

    $showPresetsSection = ($sections['presets'] ?? ($presets !== [])) && ($presets !== []);
    $showThemeSection = $showTheme ?? ($sections['theme'] ?? true);
    $showColorSection = ($sections['colors'] ?? ($colors !== [])) && ($colors !== []);
    $showGraySection = ($sections['grayColors'] ?? ($grayColors !== [])) && ($grayColors !== []);
    $showRadiusSection = $sections['radius'] ?? true;
    $showFontSection = ($sections['fonts'] ?? ($fonts !== [])) && ($fonts !== []);
    $showFontScaleSection = $sections['fontScale'] ?? true;

    $showSidebarSection = ($sections['sidebar'] ?? true) && (count($sidebarVariants) > 1);
    $showTopbarSection = $sections['topbar'] ?? true;
    $showLayoutSection = $sections['layout'] ?? true;
    $showDensitySection = $sections['density'] ?? true;
    $showWidthSection = $sections['contentWidth'] ?? true;
    $showDirectionSection = (bool) ($config['allowRtl'] ?? true);
    $showCopyConfig = (bool) ($config['copyConfig'] ?? false);
    $sidebarShortcut = $shortcut ?? null;

    $hasAppearanceTab = $showPresetsSection || $showThemeSection || $showColorSection || $showGraySection || $showRadiusSection || $showFontSection || $showFontScaleSection;
    $hasLayoutTab = $showSidebarSection || $showTopbarSection || $showLayoutSection || $showDensitySection || $showWidthSection || $showDirectionSection;
    $initialTab = $hasAppearanceTab ? 'appearance' : 'layout';
@endphp

<div
    x-data="{
        open: false,
        tab: @js($initialTab),
        copied: false,
        storageKey: @js($storageKey ?? 'filament-tweak-preferences'),
        config: @js($config),
        showTheme: @js($showThemeSection),
        dbPrefs: @js($savedPrefs ?? null),
        saveUrl: @js($saveUrl ?? null),
        prefs: {
            sidebar: @js($config['defaults']['sidebar'] ?? 'default'),
            topbar: @js($config['defaults']['topbar'] ?? 'default'),
            layout: @js($config['defaults']['layout'] ?? 'default'),
            dir: @js($config['defaults']['dir'] ?? 'ltr'),
            density: @js($config['defaults']['density'] ?? 'default'),
            radius: @js($config['defaults']['radius'] ?? 'md'),
            width: @js($config['defaults']['width'] ?? 'default'),
            fontScale: @js($config['defaults']['fontScale'] ?? 'md'),
            font: @js($config['defaults']['font'] ?? 'default'),
            color: @js($config['defaults']['color'] ?? 'default'),
            gray: @js($config['defaults']['gray'] ?? 'default'),
        },
        theme: 'system',
        tooltip: {
            show: false,
            text: '',
            top: 0,
            left: 0,
            right: 0,
            isRtl: false,
        },
        _tooltipHandlers: null,

        init() {
            let storedTheme = null;
            try {
                storedTheme = localStorage.getItem('theme');
            } catch (e) {}

            if (this.dbPrefs) {
                this.prefs = { ...this.prefs, ...this.dbPrefs };
                this.theme = this.dbPrefs.theme || storedTheme || 'system';
            } else {
                this.theme = storedTheme || 'system';

                try {
                    const saved = localStorage.getItem(this.storageKey);
                    if (saved) {
                        this.prefs = { ...this.prefs, ...JSON.parse(saved) };
                    }
                } catch (e) {}
            }

            this.apply();
            this.initTooltips();
        },

        destroy() {
            if (!this._tooltipHandlers) {
                return;
            }

            document.removeEventListener('mouseover', this._tooltipHandlers.onMouseOver);
            document.removeEventListener('scroll', this._tooltipHandlers.hide, true);
            document.removeEventListener('click', this._tooltipHandlers.hide);
            document.removeEventListener('livewire:navigating', this._tooltipHandlers.hide);
            this._tooltipHandlers = null;
        },

        initTooltips() {
            const hide = () => {
                this.tooltip.show = false;
            };

            const onMouseOver = (event) => {
                if (
                    document.documentElement.dataset.ftLayout !== 'compact' ||
                    window.innerWidth < 1024
                ) {
                    hide();
                    return;
                }

                const btn = event.target?.closest?.('.fi-sidebar-item-btn');
                if (!btn) {
                    hide();
                    return;
                }

                const labelEl = btn.querySelector('.fi-sidebar-item-label');
                const text = labelEl ? labelEl.textContent.trim() : '';
                if (!text) {
                    hide();
                    return;
                }

                const rect = btn.getBoundingClientRect();
                const isRtl = document.documentElement.getAttribute('dir') === 'rtl';

                this.tooltip = {
                    show: true,
                    text,
                    top: rect.top + rect.height / 2,
                    left: rect.right + 10,
                    right: window.innerWidth - rect.left + 10,
                    isRtl,
                };
            };

            this._tooltipHandlers = { onMouseOver, hide };

            document.addEventListener('mouseover', onMouseOver);
            document.addEventListener('scroll', hide, true);
            document.addEventListener('click', hide);
            document.addEventListener('livewire:navigating', hide);
        },

        toggleSidebar() {
            if (window.innerWidth < 1024 || !(this.config.sections?.layout ?? true)) {
                return;
            }

            const next = this.prefs.layout === 'default' ? 'compact' : 'default';
            this.set('layout', next);
        },

        syncToServer() {
            if (!this.saveUrl) {
                return;
            }

            const token = document.querySelector('meta[name=&quot;csrf-token&quot;]')?.getAttribute('content');

            fetch(this.saveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    ...(token ? { 'X-CSRF-TOKEN': token } : {}),
                },
                body: JSON.stringify({
                    sidebar: this.prefs.sidebar,
                    topbar: this.prefs.topbar,
                    layout: this.prefs.layout,
                    dir: this.prefs.dir,
                    density: this.prefs.density,
                    radius: this.prefs.radius,
                    width: this.prefs.width,
                    fontScale: this.prefs.fontScale,
                    font: this.prefs.font,
                    color: this.prefs.color,
                    gray: this.prefs.gray,
                    theme: this.theme,
                }),
            }).catch(() => {});
        },

        setTheme(value) {
            this.theme = value;
            try {
                localStorage.setItem('theme', value);
            } catch (e) {}
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: value }));

            const isDark = value === 'dark' || (value === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', isDark);

            this.syncToServer();
        },

        onExternalThemeChanged(value) {
            if (!value || value === this.theme) {
                return;
            }

            this.theme = value;
            this.syncToServer();
        },

        set(key, value) {
            this.prefs[key] = value;
            try {
                localStorage.setItem(this.storageKey, JSON.stringify(this.prefs));
            } catch (e) {}
            this.apply();
            this.syncToServer();
        },

        canApplyPref(prefKey, prefVal) {
            const sections = this.config.sections || {};

            if (prefKey === 'sidebar') {
                return Boolean(sections.sidebar) && (this.config.sidebarVariants || []).includes(prefVal);
            }
            if (prefKey === 'topbar') {
                return Boolean(sections.topbar);
            }
            if (prefKey === 'layout') {
                return Boolean(sections.layout);
            }
            if (prefKey === 'density') {
                return Boolean(sections.density);
            }
            if (prefKey === 'radius') {
                return Boolean(sections.radius);
            }
            if (prefKey === 'width') {
                return Boolean(sections.contentWidth);
            }
            if (prefKey === 'fontScale') {
                return Boolean(sections.fontScale);
            }
            if (prefKey === 'font') {
                return Boolean(sections.fonts) && (prefVal === 'default' || Boolean((this.config.fonts || {})[prefVal]));
            }
            if (prefKey === 'color') {
                return Boolean(sections.colors) && (prefVal === 'default' || Boolean((this.config.colors || {})[prefVal]));
            }
            if (prefKey === 'gray') {
                return Boolean(sections.grayColors) && (prefVal === 'default' || Boolean((this.config.grayColors || {})[prefVal]));
            }
            if (prefKey === 'dir') {
                return Boolean(this.config.allowRtl);
            }

            return false;
        },

        applyPreset(key) {
            const preset = (this.config.presets || {})[key];
            if (!preset || !preset.prefs) {
                return;
            }

            const next = { ...this.prefs };

            Object.entries(preset.prefs).forEach(([prefKey, prefVal]) => {
                if (this.canApplyPref(prefKey, prefVal)) {
                    next[prefKey] = prefVal;
                }
            });

            this.prefs = next;
            try {
                localStorage.setItem(this.storageKey, JSON.stringify(this.prefs));
            } catch (e) {}
            this.apply();
            this.syncToServer();
        },

        isPresetActive(key) {
            const preset = (this.config.presets || {})[key];
            if (!preset || !preset.prefs) {
                return false;
            }

            const applicable = Object.entries(preset.prefs).filter(([prefKey, prefVal]) => this.canApplyPref(prefKey, prefVal));

            return applicable.length > 0 && applicable.every(([prefKey, prefVal]) => this.prefs[prefKey] === prefVal);
        },

        updatePrefs(detail) {
            if (!detail || typeof detail !== 'object') {
                return;
            }

            this.prefs = { ...this.prefs, ...detail };
            try {
                localStorage.setItem(this.storageKey, JSON.stringify(this.prefs));
            } catch (e) {}
            this.apply();
            this.syncToServer();
        },

        resetAll() {
            this.prefs = {
                sidebar: this.config.defaults.sidebar || 'default',
                topbar: this.config.defaults.topbar || 'default',
                layout: this.config.defaults.layout || 'default',
                dir: this.config.defaults.dir || 'ltr',
                density: this.config.defaults.density || 'default',
                radius: this.config.defaults.radius || 'md',
                width: this.config.defaults.width || 'default',
                fontScale: this.config.defaults.fontScale || 'md',
                font: this.config.defaults.font || 'default',
                color: this.config.defaults.color || 'default',
                gray: this.config.defaults.gray || 'default',
            };
            try {
                localStorage.removeItem(this.storageKey);
            } catch (e) {}
            this.apply();

            if (this.showTheme) {
                this.setTheme('system');
            } else {
                this.syncToServer();
            }
        },

        buildPhpConfig() {
            const mapping = [
                ['sidebarVariant', 'sidebar', 'default'],
                ['topbar', 'topbar', 'default'],
                ['layout', 'layout', 'default'],
                ['direction', 'dir', 'ltr'],
                ['density', 'density', 'default'],
                ['radius', 'radius', 'md'],
                ['contentWidth', 'width', 'default'],
                ['fontScale', 'fontScale', 'md'],
                ['font', 'font', 'default'],
                ['color', 'color', 'default'],
                ['gray', 'gray', 'default'],
            ];

            const args = mapping
                .filter(([, key, base]) => this.prefs[key] && this.prefs[key] !== base)
                .map(([param, key]) => `        ${param}: '${String(this.prefs[key]).replace(/'/g, '\\\'')}',`);

            if (args.length === 0) {
                return 'FilamentTweakPlugin::make()';
            }

            return `FilamentTweakPlugin::make()\n    ->defaults(\n${args.join('\n')}\n    )`;
        },

        copyPhpConfig() {
            const snippet = this.buildPhpConfig();
            const markCopied = () => {
                this.copied = true;
                setTimeout(() => {
                    this.copied = false;
                }, 2000);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(snippet).then(markCopied).catch(() => {});
                return;
            }

            const textarea = document.createElement('textarea');
            textarea.value = snippet;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            try {
                document.execCommand('copy');
                markCopied();
            } catch (e) {}
            document.body.removeChild(textarea);
        },

        applyPalette(prefix, palettes, key) {
            const root = document.documentElement;
            const shades = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];

            if (key && key !== 'default' && palettes[key]) {
                Object.entries(palettes[key]).forEach(([shade, value]) => {
                    root.style.setProperty(`--${prefix}-${shade}`, value);
                });
            } else {
                shades.forEach((shade) => {
                    root.style.removeProperty(`--${prefix}-${shade}`);
                });
            }
        },

        applyFont() {
            const root = document.documentElement;
            const fonts = this.config.fonts || {};
            const fontKey = this.prefs.font || 'default';

            if (fontKey !== 'default' && fonts[fontKey]) {
                const font = fonts[fontKey];
                if (font.url && !document.getElementById('ft-font-' + fontKey)) {
                    const link = document.createElement('link');
                    link.id = 'ft-font-' + fontKey;
                    link.rel = 'stylesheet';
                    link.href = font.url;
                    document.head.appendChild(link);
                }
                if (font.family) {
                    root.style.setProperty('--font-family', font.family);
                    root.style.setProperty('--font-sans', font.family);
                }
            } else {
                root.style.removeProperty('--font-family');
                root.style.removeProperty('--font-sans');
            }
        },

        apply() {
            const root = document.documentElement;
            root.dataset.ftSidebar = this.prefs.sidebar;
            root.dataset.ftTopbar = this.prefs.topbar;
            root.dataset.ftLayout = this.prefs.layout;
            root.dataset.ftDensity = this.prefs.density;
            root.dataset.ftRadius = this.prefs.radius;
            root.dataset.ftWidth = this.prefs.width;
            root.dataset.ftFontScale = this.prefs.fontScale;

            if (this.config.allowRtl && (this.prefs.dir === 'ltr' || this.prefs.dir === 'rtl')) {
                root.setAttribute('dir', this.prefs.dir);
            }

            this.applyPalette('primary', this.config.colors || {}, this.prefs.color || 'default');
            this.applyPalette('gray', this.config.grayColors || {}, this.prefs.gray || 'default');
            this.applyFont();
        }
    }"
    x-on:keydown.escape.window="open = false"
    @if ($showLayoutSection && $sidebarShortcut)
        x-on:keydown.window="
            const target = $event.target;
            const tag = target?.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || target?.isContentEditable || target?.closest?.('[contenteditable=&quot;true&quot;]')) {
                return;
            }
            if (($event.metaKey || $event.ctrlKey) && $event.key?.toLowerCase() === @js($sidebarShortcut) && window.innerWidth >= 1024) {
                $event.preventDefault();
                toggleSidebar();
            }
        "
    @endif
    x-on:ft-open-drawer.window="open = true"
    x-on:ft-toggle-drawer.window="open = ! open"
    x-on:ft-toggle-sidebar.window="toggleSidebar()"
    x-on:ft-prefs-updated.window="updatePrefs($event.detail)"
    x-on:theme-changed.window="onExternalThemeChanged($event.detail)"
    class="ft-root"
>
    {{-- Backdrop --}}
    <div x-show="open" x-cloak x-transition.opacity.duration.200ms x-on:click="open = false" class="ft-backdrop"></div>

    {{-- Slide-over Drawer --}}
    <aside
        x-show="open"
        x-cloak
        x-trap.noscroll="open"
        x-transition:enter="ft-transition"
        x-transition:enter-start="ft-drawer-hidden"
        x-transition:enter-end="ft-drawer-visible"
        x-transition:leave="ft-transition"
        x-transition:leave-start="ft-drawer-visible"
        x-transition:leave-end="ft-drawer-hidden"
        class="ft-drawer"
        role="dialog"
        aria-modal="true"
        aria-label="{{ __('filament-tweak::tweak.drawer.title') }}"
    >
        <div class="ft-drawer-header">
            <div>
                <h2 class="ft-drawer-title">{{ __('filament-tweak::tweak.drawer.title') }}</h2>
                <p class="ft-drawer-subtitle">{{ __('filament-tweak::tweak.drawer.subtitle') }}</p>
            </div>
            <button type="button" x-on:click="open = false" class="ft-close-btn" aria-label="{{ __('filament-tweak::tweak.drawer.close') }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ft-icon-sm">
                    <path d="M18 6 6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>

        @if ($hasAppearanceTab && $hasLayoutTab)
            <div class="ft-tabs-wrap">
                <div class="ft-tabs" role="tablist">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="tab === 'appearance'"
                        :data-state="tab === 'appearance' ? 'active' : 'inactive'"
                        x-on:click="tab = 'appearance'"
                        class="ft-tab"
                    >
                        {{ __('filament-tweak::tweak.tabs.appearance') }}
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="tab === 'layout'"
                        :data-state="tab === 'layout' ? 'active' : 'inactive'"
                        x-on:click="tab = 'layout'"
                        class="ft-tab"
                    >
                        {{ __('filament-tweak::tweak.tabs.layout') }}
                    </button>
                </div>
            </div>
        @endif

        <div class="ft-drawer-body">
            {{-- ================= APPEARANCE TAB ================= --}}
            @if ($hasAppearanceTab)
                <div x-show="tab === 'appearance'" class="ft-tab-panel">
                    {{-- Presets --}}
                    @if ($showPresetsSection)
                        <div class="ft-section">
                            <div class="ft-section-head">
                                <span class="ft-label">{{ __('filament-tweak::tweak.sections.presets.label') }}</span>
                            </div>
                            <div class="ft-grid-2 ft-presets">
                                @foreach ($presets as $presetKey => $preset)
                                    <button
                                        type="button"
                                        x-on:click="applyPreset(@js($presetKey))"
                                        :data-state="isPresetActive(@js($presetKey)) ? 'checked' : 'unchecked'"
                                        class="ft-item"
                                    >
                                        <div class="ft-thumb">
                                            <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                            @if ($presetKey === 'classic')
                                                {{-- Classic: standard sidebar + solid topbar + balanced cards --}}
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                                    <rect x="0" y="0" width="21" height="51.14" opacity="0.22" stroke="none"/>
                                                    <rect x="21" y="0" width="58.86" height="9" opacity="0.32" stroke="none"/>
                                                    <circle cx="6.5" cy="6.5" r="2.4" opacity="0.8" stroke="none"/>
                                                    <rect x="11" y="5.3" width="6.5" height="2.4" rx="1.2" opacity="0.65" stroke="none"/>
                                                    <rect x="4" y="14" width="13" height="2.2" rx="1.1" opacity="0.7" stroke="none"/>
                                                    <rect x="4" y="19" width="10.5" height="2.2" rx="1.1" opacity="0.45" stroke="none"/>
                                                    <rect x="4" y="24" width="12" height="2.2" rx="1.1" opacity="0.45" stroke="none"/>
                                                    <rect x="26" y="14" width="23" height="12" rx="2.2" opacity="0.45" stroke="none"/>
                                                    <rect x="52" y="14" width="23" height="12" rx="2.2" opacity="0.3" stroke="none"/>
                                                    <rect x="26" y="29.5" width="49" height="16.5" rx="2.2" opacity="0.35" stroke="none"/>
                                                </svg>
                                            @elseif ($presetKey === 'modern')
                                                {{-- Modern Glass: floating rounded sidebar + translucent glass topbar --}}
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                                    <rect x="0" y="0" width="79.86" height="9.5" opacity="0.24" stroke="none"/>
                                                    <line x1="0" y1="9.5" x2="79.86" y2="9.5" stroke-width="1" opacity="0.45"/>
                                                    <rect x="4" y="13" width="17" height="34" rx="3.5" opacity="0.78" stroke="none"/>
                                                    <g stroke="#fff" stroke-linecap="round">
                                                        <circle cx="8.5" cy="18" r="1.8" fill="#fff" opacity="0.85" stroke="none"/>
                                                        <path fill="none" opacity="0.75" stroke-width="1.8px" d="M7.2 24h9.5"/>
                                                        <path fill="none" opacity="0.55" stroke-width="1.8px" d="M7.2 28.5h7.5"/>
                                                        <path fill="none" opacity="0.55" stroke-width="1.8px" d="M7.2 33h8.5"/>
                                                    </g>
                                                    <rect x="25.5" y="13" width="24" height="13" rx="3.5" opacity="0.38" stroke="none"/>
                                                    <rect x="52.5" y="13" width="23" height="13" rx="3.5" opacity="0.26" stroke="none"/>
                                                    <rect x="25.5" y="29" width="50" height="18" rx="3.5" opacity="0.32" stroke="none"/>
                                                </svg>
                                            @elseif ($presetKey === 'pro')
                                                {{-- Compact Pro: icon-only rail + dense sharp data rows --}}
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                                    <rect x="3" y="4" width="7.5" height="43.14" rx="1.2" opacity="0.82" stroke="none"/>
                                                    <g fill="#fff" stroke="none">
                                                        <rect x="5" y="8" width="3.5" height="3.5" rx="0.8" opacity="0.9"/>
                                                        <rect x="5" y="15" width="3.5" height="2.4" rx="0.6" opacity="0.65"/>
                                                        <rect x="5" y="20" width="3.5" height="2.4" rx="0.6" opacity="0.65"/>
                                                        <rect x="5" y="25" width="3.5" height="2.4" rx="0.6" opacity="0.65"/>
                                                    </g>
                                                    <rect x="14" y="4" width="62.86" height="43.14" rx="1.2" opacity="0.14" stroke="none"/>
                                                    <rect x="17.5" y="8" width="55.86" height="4.5" rx="0.8" opacity="0.72" stroke="none"/>
                                                    <rect x="17.5" y="15.5" width="55.86" height="4" rx="0.8" opacity="0.45" stroke="none"/>
                                                    <rect x="17.5" y="22" width="55.86" height="4" rx="0.8" opacity="0.45" stroke="none"/>
                                                    <rect x="17.5" y="28.5" width="55.86" height="4" rx="0.8" opacity="0.45" stroke="none"/>
                                                    <rect x="17.5" y="35" width="55.86" height="4" rx="0.8" opacity="0.35" stroke="none"/>
                                                    <rect x="17.5" y="41.5" width="38" height="3.5" rx="0.8" opacity="0.3" stroke="none"/>
                                                </svg>
                                            @elseif ($presetKey === 'soft')
                                                {{-- Soft & Warm: floating pill topbar + floating soft sidebar + roomy cards --}}
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                                    <rect x="4" y="3.5" width="71.86" height="8" rx="4" opacity="0.72" stroke="none"/>
                                                    <rect x="4" y="14.5" width="16.5" height="33" rx="4.5" opacity="0.45" stroke="none"/>
                                                    <rect x="7.5" y="19" width="9.5" height="2.5" rx="1.25" opacity="0.75" stroke="none"/>
                                                    <rect x="7.5" y="24.5" width="7.5" height="2.5" rx="1.25" opacity="0.55" stroke="none"/>
                                                    <rect x="7.5" y="30" width="8.5" height="2.5" rx="1.25" opacity="0.55" stroke="none"/>
                                                    <rect x="24.5" y="14.5" width="51.36" height="15" rx="5" opacity="0.35" stroke="none"/>
                                                    <rect x="24.5" y="32.5" width="51.36" height="15" rx="5" opacity="0.25" stroke="none"/>
                                                </svg>
                                            @else
                                                {{-- Generic fallback preview for developer-defined custom presets --}}
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                                    <rect x="2" y="2" width="75.86" height="47.14" rx="3.5" opacity="0.14" stroke="none"/>
                                                    <rect x="6" y="6" width="16" height="39.14" rx="2.5" opacity="0.65" stroke="none"/>
                                                    <rect x="26" y="6" width="47.86" height="8" rx="2.5" opacity="0.45" stroke="none"/>
                                                    <rect x="26" y="17.5" width="22.5" height="12" rx="2.5" opacity="0.35" stroke="none"/>
                                                    <rect x="51.5" y="17.5" width="22.36" height="12" rx="2.5" opacity="0.25" stroke="none"/>
                                                    <rect x="26" y="32.5" width="47.86" height="12.64" rx="2.5" opacity="0.3" stroke="none"/>
                                                </svg>
                                            @endif
                                        </div>
                                        <span class="ft-item-label">{{ $preset['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Theme --}}
                    @if ($showThemeSection)
                        <div class="ft-section">
                            <div class="ft-section-head">
                                <span class="ft-label">{{ __('filament-tweak::tweak.sections.theme.label') }}</span>
                                <button x-show="theme !== 'system'" x-on:click="setTheme('system')" type="button" class="ft-mini-reset" title="{{ __('filament-tweak::tweak.sections.theme.reset') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ft-icon-xs"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                </button>
                            </div>
                            <div class="ft-grid-3">
                                {{-- System --}}
                                <button type="button" x-on:click="setTheme('system')" :data-state="theme === 'system' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <path opacity="0.2" d="M0 0.03H22.88V51.17H0z"/>
                                            <circle cx="6.7" cy="7.04" r="3.54" fill="#fff" opacity="0.8" stroke="#fff" stroke-linecap="round" stroke-miterlimit="10"/>
                                            <path d="M18.12 6.39h-5.87c-.6 0-1.09-.45-1.09-1s.49-1 1.09-1h5.87c.6 0 1.09.45 1.09 1s-.49 1-1.09 1zM16.55 9.77h-4.24c-.55 0-1-.45-1-1s.45-1 1-1h4.24c.55 0 1 .45 1 1s-.45 1-1 1z" fill="#fff" stroke="none" opacity="0.75"/>
                                            <path d="M18.32 17.37H4.59c-.69 0-1.25-.47-1.25-1.05s.56-1.05 1.25-1.05h13.73c.69 0 1.25.47 1.25 1.05s-.56 1.05-1.25 1.05z" fill="#fff" stroke="none" opacity="0.72"/>
                                            <path d="M15.34 21.26h-11c-.55 0-1-.41-1-.91s.45-.91 1-.91h11c.55 0 1 .41 1 .91s-.45.91-1 .91z" fill="#fff" stroke="none" opacity="0.55"/>
                                            <path d="M16.46 25.57H4.43c-.6 0-1.09-.44-1.09-.98s.49-.98 1.09-.98h12.03c.6 0 1.09.44 1.09.98s-.49.98-1.09.98z" fill="#fff" stroke="none" opacity="0.67"/>
                                            <rect x="33.36" y="19.73" width="2.75" height="3.42" rx="0.33" ry="0.33" opacity="0.31" stroke="none"/>
                                            <rect x="29.64" y="16.57" width="2.75" height="6.58" rx="0.33" ry="0.33" opacity="0.4" stroke="none"/>
                                            <rect x="37.16" y="14.44" width="2.75" height="8.7" rx="0.33" ry="0.33" opacity="0.26" stroke="none"/>
                                            <rect x="41.19" y="10.75" width="2.75" height="12.4" rx="0.33" ry="0.33" opacity="0.37" stroke="none"/>
                                            <g><circle cx="62.74" cy="16.32" r="8" opacity="0.25"/><path d="M62.74 16.32l4.1-6.87c1.19.71 2.18 1.72 2.86 2.92s1.04 2.57 1.04 3.95h-8z" opacity="0.45"/></g>
                                            <rect x="29.64" y="27.75" width="41.62" height="18.62" rx="1.69" ry="1.69" opacity="0.3" stroke="none"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.theme.options.system') }}</span>
                                </button>

                                {{-- Light --}}
                                <button type="button" x-on:click="setTheme('light')" :data-state="theme === 'light' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg">
                                            <g fill="#d9d9d9"><rect x="0.53" y="0.5" width="78.83" height="50.14" rx="3.5" ry="3.5"/><path d="M75.86 1c1.65 0 3 1.35 3 3v43.14c0 1.65-1.35 3-3 3H4.03c-1.65 0-3-1.35-3-3V4c0-1.65 1.35-3 3-3h71.83m0-1H4.03c-2.21 0-4 1.79-4 4v43.14c0 2.21 1.79 4 4 4h71.83c2.21 0 4-1.79 4-4V4c0-2.21-1.79-4-4-4z"/></g>
                                            <path d="M22.88 0h52.97c2.21 0 4 1.79 4 4v43.14c0 2.21-1.79 4-4 4H22.88V0z" fill="#ecedef"/>
                                            <circle cx="6.7" cy="7.04" r="3.54" fill="#fff"/>
                                            <path d="M18.12 6.39h-5.87c-.6 0-1.09-.45-1.09-1s.49-1 1.09-1h5.87c.6 0 1.09.45 1.09 1s-.49 1-1.09 1zM16.55 9.77h-4.24c-.55 0-1-.45-1-1s.45-1 1-1h4.24c.55 0 1 .45 1 1s-.45 1-1 1zM18.32 17.37H4.59c-.69 0-1.25-.47-1.25-1.05s.56-1.05 1.25-1.05h13.73c.69 0 1.25.47 1.25 1.05s-.56 1.05-1.25 1.05zM15.34 21.26h-11c-.55 0-1-.41-1-.91s.45-.91 1-.91h11c.55 0 1 .41 1 .91s-.45.91-1 .91zM16.46 25.57H4.43c-.6 0-1.09-.44-1.09-.98s.49-.98 1.09-.98h12.03c.6 0 1.09.44 1.09.98s-.49.98-1.09.98z" fill="#fff"/>
                                            <g fill="#c0c4c4"><rect x="33.36" y="19.73" width="2.75" height="3.42" rx="0.33" ry="0.33" opacity="0.32"/><rect x="29.64" y="16.57" width="2.75" height="6.58" rx="0.33" ry="0.33" opacity="0.44"/><rect x="37.16" y="14.44" width="2.75" height="8.7" rx="0.33" ry="0.33" opacity="0.53"/><rect x="41.19" y="10.75" width="2.75" height="12.4" rx="0.33" ry="0.33" opacity="0.53"/></g>
                                            <circle cx="62.74" cy="16.32" r="8" fill="#fff"/>
                                            <g fill="#d9d9d9"><path d="M63.62 15.82L67 10.15c.93.64 1.7 1.48 2.26 2.47.56.98.89 2.08.96 3.21h-6.6z"/><path d="M67.14 10.88a6.977 6.977 0 012.52 4.44h-5.17l2.65-4.44m-.31-1.43l-4.1 6.87h8c0-1.39-.36-2.75-1.04-3.95s-1.67-2.21-2.86-2.92z"/></g>
                                            <rect x="29.64" y="27.75" width="41.62" height="18.62" rx="1.69" ry="1.69" fill="#fff"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.theme.options.light') }}</span>
                                </button>

                                {{-- Dark --}}
                                <button type="button" x-on:click="setTheme('dark')" :data-state="theme === 'dark' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg">
                                            <g fill="#1d2b3f"><rect x="0.53" y="0.5" width="78.83" height="50.14" rx="3.5" ry="3.5"/><path d="M75.86 1c1.65 0 3 1.35 3 3v43.14c0 1.65-1.35 3-3 3H4.03c-1.65 0-3-1.35-3-3V4c0-1.65 1.35-3 3-3h71.83m0-1H4.03c-2.21 0-4 1.79-4 4v43.14c0 2.21 1.79 4 4 4h71.83c2.21 0 4-1.79 4-4V4c0-2.21-1.79-4-4-4z"/></g>
                                            <path d="M22.88 0h52.97c2.21 0 4 1.79 4 4v43.14c0 2.21-1.79 4-4 4H22.88V0z" fill="#0d1628"/>
                                            <circle cx="6.7" cy="7.04" r="3.54" fill="#426187"/>
                                            <path d="M18.12 6.39h-5.87c-.6 0-1.09-.45-1.09-1s.49-1 1.09-1h5.87c.6 0 1.09.45 1.09 1s-.49 1-1.09 1zM16.55 9.77h-4.24c-.55 0-1-.45-1-1s.45-1 1-1h4.24c.55 0 1 .45 1 1s-.45 1-1 1zM18.32 17.37H4.59c-.69 0-1.25-.47-1.25-1.05s.56-1.05 1.25-1.05h13.73c.69 0 1.25.47 1.25 1.05s-.56 1.05-1.25 1.05zM15.34 21.26h-11c-.55 0-1-.41-1-.91s.45-.91 1-.91h11c.55 0 1 .41 1 .91s-.45.91-1 .91zM16.46 25.57H4.43c-.6 0-1.09-.44-1.09-.98s.49-.98 1.09-.98h12.03c.6 0 1.09.44 1.09.98s-.49.98-1.09.98z" fill="#426187"/>
                                            <g fill="#2a62bc"><rect x="33.36" y="19.73" width="2.75" height="3.42" rx="0.33" ry="0.33" opacity="0.32"/><rect x="29.64" y="16.57" width="2.75" height="6.58" rx="0.33" ry="0.33" opacity="0.44"/><rect x="37.16" y="14.44" width="2.75" height="8.7" rx="0.33" ry="0.33" opacity="0.53"/><rect x="41.19" y="10.75" width="2.75" height="12.4" rx="0.33" ry="0.33" opacity="0.53"/></g>
                                            <circle cx="62.74" cy="16.32" r="8" fill="#2f5491" opacity="0.5"/>
                                            <path d="M62.74 16.32l4.1-6.87c1.19.71 2.18 1.72 2.86 2.92s1.04 2.57 1.04 3.95h-8z" fill="#2f5491" opacity="0.74"/>
                                            <rect x="29.64" y="27.75" width="41.62" height="18.62" rx="1.69" ry="1.69" fill="#17273f"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.theme.options.dark') }}</span>
                                </button>
                            </div>
                        </div>
                    @endif

                    {{-- Accent Color --}}
                    @if ($showColorSection)
                        <div class="ft-section">
                            <div class="ft-section-head">
                                <span class="ft-label">{{ __('filament-tweak::tweak.sections.color.label') }}</span>
                                <button x-show="prefs.color !== (config.defaults.color || 'default')" x-on:click="set('color', config.defaults.color || 'default')" type="button" class="ft-mini-reset" title="{{ __('filament-tweak::tweak.sections.color.reset') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ft-icon-xs"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                </button>
                            </div>
                            <div class="ft-swatches">
                                <button
                                    type="button"
                                    x-on:click="set('color', 'default')"
                                    :data-state="prefs.color === 'default' ? 'checked' : 'unchecked'"
                                    class="ft-swatch ft-swatch-default"
                                    title="{{ __('filament-tweak::tweak.sections.color.default') }}"
                                    aria-label="{{ __('filament-tweak::tweak.sections.color.default') }}"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="ft-swatch-check"><path d="M20 6 9 17l-5-5"/></svg>
                                </button>

                                @foreach ($colors as $colorName => $palette)
                                    <button
                                        type="button"
                                        x-on:click="set('color', @js($colorName))"
                                        :data-state="prefs.color === @js($colorName) ? 'checked' : 'unchecked'"
                                        class="ft-swatch"
                                        style="--ft-swatch-color: {{ $palette[500] ?? $palette['500'] ?? '#6366f1' }};"
                                        title="{{ ucfirst($colorName) }}"
                                        aria-label="{{ ucfirst($colorName) }}"
                                    >
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="ft-swatch-check"><path d="M20 6 9 17l-5-5"/></svg>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Surface / Gray Palette --}}
                    @if ($showGraySection)
                        <div class="ft-section">
                            <div class="ft-section-head">
                                <span class="ft-label">{{ __('filament-tweak::tweak.sections.gray.label') }}</span>
                                <button x-show="prefs.gray !== (config.defaults.gray || 'default')" x-on:click="set('gray', config.defaults.gray || 'default')" type="button" class="ft-mini-reset" title="{{ __('filament-tweak::tweak.sections.gray.reset') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ft-icon-xs"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                </button>
                            </div>
                            <div class="ft-swatches">
                                <button
                                    type="button"
                                    x-on:click="set('gray', 'default')"
                                    :data-state="prefs.gray === 'default' ? 'checked' : 'unchecked'"
                                    class="ft-swatch ft-swatch-gray-default"
                                    title="{{ __('filament-tweak::tweak.sections.gray.default') }}"
                                    aria-label="{{ __('filament-tweak::tweak.sections.gray.default') }}"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="ft-swatch-check"><path d="M20 6 9 17l-5-5"/></svg>
                                </button>

                                @foreach ($grayColors as $grayName => $palette)
                                    <button
                                        type="button"
                                        x-on:click="set('gray', @js($grayName))"
                                        :data-state="prefs.gray === @js($grayName) ? 'checked' : 'unchecked'"
                                        class="ft-swatch"
                                        style="--ft-swatch-color: {{ $palette[500] ?? $palette['500'] ?? '#71717a' }};"
                                        title="{{ ucfirst($grayName) }}"
                                        aria-label="{{ ucfirst($grayName) }}"
                                    >
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="ft-swatch-check"><path d="M20 6 9 17l-5-5"/></svg>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Border Radius --}}
                    @if ($showRadiusSection)
                        <div class="ft-section">
                            <div class="ft-section-head">
                                <span class="ft-label">{{ __('filament-tweak::tweak.sections.radius.label') }}</span>
                                <button x-show="prefs.radius !== (config.defaults.radius || 'md')" x-on:click="set('radius', config.defaults.radius || 'md')" type="button" class="ft-mini-reset" title="{{ __('filament-tweak::tweak.sections.radius.reset') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ft-icon-xs"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                </button>
                            </div>
                            <div class="ft-grid-5">
                                @foreach (['none' => 0, 'sm' => 3, 'md' => 6, 'lg' => 10, 'xl' => 15] as $radius => $rx)
                                    <button
                                        type="button"
                                        x-on:click="set('radius', @js($radius))"
                                        :data-state="prefs.radius === @js($radius) ? 'checked' : 'unchecked'"
                                        class="ft-item"
                                    >
                                        <div class="ft-thumb">
                                            <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 44 36" class="ft-svg ft-svg-dynamic">
                                                <rect x="8" y="8" width="44" height="36" rx="{{ $rx }}" ry="{{ $rx }}" fill-opacity="0.2" stroke-width="3"/>
                                            </svg>
                                        </div>
                                        <span class="ft-item-label">{{ __("filament-tweak::tweak.sections.radius.options.{$radius}") }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Font Family --}}
                    @if ($showFontSection)
                        <div class="ft-section">
                            <div class="ft-section-head">
                                <span class="ft-label">{{ __('filament-tweak::tweak.sections.font.label') }}</span>
                                <button x-show="prefs.font !== (config.defaults.font || 'default')" x-on:click="set('font', config.defaults.font || 'default')" type="button" class="ft-mini-reset" title="{{ __('filament-tweak::tweak.sections.font.reset') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ft-icon-xs"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                </button>
                            </div>
                            <div class="ft-grid-3">
                                <button
                                    type="button"
                                    x-on:click="set('font', 'default')"
                                    :data-state="prefs.font === 'default' ? 'checked' : 'unchecked'"
                                    class="ft-item"
                                >
                                    <div class="ft-thumb ft-font-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <span class="ft-font-sample">Aa</span>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.font.default') }}</span>
                                </button>

                                @foreach ($fonts as $fontKey => $font)
                                    <button
                                        type="button"
                                        x-on:click="set('font', @js($fontKey))"
                                        :data-state="prefs.font === @js($fontKey) ? 'checked' : 'unchecked'"
                                        class="ft-item"
                                    >
                                        <div class="ft-thumb ft-font-thumb">
                                            <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                            <span class="ft-font-sample" style="font-family: {{ $font['family'] }};">Aa</span>
                                        </div>
                                        <span class="ft-item-label">{{ $font['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Font Size --}}
                    @if ($showFontScaleSection)
                        <div class="ft-section">
                            <div class="ft-section-head">
                                <span class="ft-label">{{ __('filament-tweak::tweak.sections.font_scale.label') }}</span>
                                <button x-show="prefs.fontScale !== (config.defaults.fontScale || 'md')" x-on:click="set('fontScale', config.defaults.fontScale || 'md')" type="button" class="ft-mini-reset" title="{{ __('filament-tweak::tweak.sections.font_scale.reset') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ft-icon-xs"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                </button>
                            </div>
                            <div class="ft-grid-3">
                                {{-- Small --}}
                                <button type="button" x-on:click="set('fontScale', 'sm')" :data-state="prefs.fontScale === 'sm' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <rect x="2" y="2" width="75.86" height="47.14" rx="3" opacity="0.14" stroke="none"/>
                                            <rect x="10" y="13" width="26" height="4" rx="1.5" opacity="0.85" stroke="none"/>
                                            <rect x="10" y="21" width="58" height="2.4" rx="1.2" opacity="0.55" stroke="none"/>
                                            <rect x="10" y="26.5" width="52" height="2.4" rx="1.2" opacity="0.45" stroke="none"/>
                                            <rect x="10" y="32" width="40" height="2.4" rx="1.2" opacity="0.35" stroke="none"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.font_scale.options.sm') }}</span>
                                </button>

                                {{-- Default --}}
                                <button type="button" x-on:click="set('fontScale', 'md')" :data-state="prefs.fontScale === 'md' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <rect x="2" y="2" width="75.86" height="47.14" rx="3" opacity="0.14" stroke="none"/>
                                            <rect x="10" y="11" width="34" height="5.5" rx="2" opacity="0.85" stroke="none"/>
                                            <rect x="10" y="21.5" width="58" height="3.4" rx="1.7" opacity="0.55" stroke="none"/>
                                            <rect x="10" y="28.5" width="50" height="3.4" rx="1.7" opacity="0.45" stroke="none"/>
                                            <rect x="10" y="35.5" width="36" height="3.4" rx="1.7" opacity="0.35" stroke="none"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.font_scale.options.md') }}</span>
                                </button>

                                {{-- Large --}}
                                <button type="button" x-on:click="set('fontScale', 'lg')" :data-state="prefs.fontScale === 'lg' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <rect x="2" y="2" width="75.86" height="47.14" rx="3" opacity="0.14" stroke="none"/>
                                            <rect x="10" y="10" width="44" height="7.5" rx="2.5" opacity="0.85" stroke="none"/>
                                            <rect x="10" y="23" width="58" height="5" rx="2.2" opacity="0.55" stroke="none"/>
                                            <rect x="10" y="32.5" width="46" height="5" rx="2.2" opacity="0.45" stroke="none"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.font_scale.options.lg') }}</span>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            {{-- ================= LAYOUT TAB ================= --}}
            @if ($hasLayoutTab)
                <div x-show="tab === 'layout'" class="ft-tab-panel">
                    {{-- Sidebar --}}
                    @if ($showSidebarSection)
                        <div class="ft-section">
                            <div class="ft-section-head">
                                <span class="ft-label">{{ __('filament-tweak::tweak.sections.sidebar.label') }}</span>
                                <button x-show="prefs.sidebar !== (config.defaults.sidebar || 'default')" x-on:click="set('sidebar', config.defaults.sidebar || 'default')" type="button" class="ft-mini-reset" title="{{ __('filament-tweak::tweak.sections.sidebar.reset') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ft-icon-xs"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                </button>
                            </div>
                            <div class="ft-grid-3">
                                @if (in_array('inset', $sidebarVariants, true))
                                    {{-- Inset --}}
                                    <button type="button" x-on:click="set('sidebar', 'inset')" :data-state="prefs.sidebar === 'inset' ? 'checked' : 'unchecked'" class="ft-item">
                                        <div class="ft-thumb">
                                            <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                                <rect x="23.39" y="5.57" width="50.22" height="40" rx="2" ry="2" opacity="0.2" stroke-linecap="round" stroke-miterlimit="10"/>
                                                <path fill="none" opacity="0.72" stroke-linecap="round" stroke-miterlimit="10" stroke-width="2px" d="M5.08 17.05L17.31 17.05"/>
                                                <path fill="none" opacity="0.48" stroke-linecap="round" stroke-miterlimit="10" stroke-width="2px" d="M5.08 24.25L15.6 24.25"/>
                                                <path fill="none" opacity="0.55" stroke-linecap="round" stroke-miterlimit="10" stroke-width="2px" d="M5.08 20.54L14.46 20.54"/>
                                                <g stroke-linecap="round" stroke-miterlimit="10"><circle cx="7.04" cy="9.57" r="2.54" opacity="0.8"/><path fill="none" opacity="0.8" stroke-width="2px" d="M11.59 8.3L17.31 8.3"/><path fill="none" opacity="0.6" d="M11.38 10.95L16.44 10.95"/></g>
                                            </svg>
                                        </div>
                                        <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.sidebar.options.inset') }}</span>
                                    </button>
                                @endif

                                @if (in_array('floating', $sidebarVariants, true))
                                    {{-- Floating --}}
                                    <button type="button" x-on:click="set('sidebar', 'floating')" :data-state="prefs.sidebar === 'floating' ? 'checked' : 'unchecked'" class="ft-item">
                                        <div class="ft-thumb">
                                            <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                                <rect x="5.89" y="5.15" width="19.74" height="40" rx="2" ry="2" opacity="0.8" stroke-linecap="round" stroke-miterlimit="10"/>
                                                <g stroke="#fff" stroke-linecap="round" stroke-miterlimit="10">
                                                    <path fill="none" opacity="0.72" stroke-width="2px" d="M9.81 18.36L22.04 18.36"/>
                                                    <path fill="none" opacity="0.48" stroke-width="2px" d="M9.81 25.57L20.33 25.57"/>
                                                    <path fill="none" opacity="0.55" stroke-width="2px" d="M9.81 21.85L19.18 21.85"/>
                                                    <circle cx="11.76" cy="10.88" r="2.54" fill="#fff" opacity="0.8"/>
                                                    <path fill="none" opacity="0.8" stroke-width="2px" d="M16.31 9.62L22.04 9.62"/>
                                                    <path fill="none" opacity="0.6" d="M16.1 12.27L21.16 12.27"/>
                                                </g>
                                                <path fill="none" opacity="0.62" stroke-linecap="round" stroke-miterlimit="10" stroke-width="3px" d="M30.59 9.62L35.85 9.62"/>
                                                <rect x="29.94" y="13.42" width="26.03" height="2.73" rx="0.64" ry="0.64" opacity="0.44"/>
                                                <rect x="29.94" y="19.28" width="43.11" height="25.87" rx="2" ry="2" opacity="0.3"/>
                                            </svg>
                                        </div>
                                        <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.sidebar.options.floating') }}</span>
                                    </button>
                                @endif

                                @if (in_array('default', $sidebarVariants, true))
                                    {{-- Sidebar (Default) --}}
                                    <button type="button" x-on:click="set('sidebar', 'default')" :data-state="prefs.sidebar === 'default' ? 'checked' : 'unchecked'" class="ft-item">
                                        <div class="ft-thumb">
                                            <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                                <path d="M23.42.51h51.99c2.21 0 4 1.79 4 4v42.18c0 2.21-1.79 4-4 4H23.42s-.04-.02-.04-.04V.55s.02-.04.04-.04z" opacity="0.2"/>
                                                <path fill="none" opacity="0.72" stroke-linecap="round" stroke-miterlimit="10" stroke-width="2px" d="M5.56 14.88L17.78 14.88"/>
                                                <path fill="none" opacity="0.48" stroke-linecap="round" stroke-miterlimit="10" stroke-width="2px" d="M5.56 22.09L16.08 22.09"/>
                                                <path fill="none" opacity="0.55" stroke-linecap="round" stroke-miterlimit="10" stroke-width="2px" d="M5.56 18.38L14.93 18.38"/>
                                                <g stroke-linecap="round" stroke-miterlimit="10"><circle cx="7.51" cy="7.4" r="2.54" opacity="0.8"/><path fill="none" opacity="0.8" stroke-width="2px" d="M12.06 6.14L17.78 6.14"/><path fill="none" opacity="0.6" d="M11.85 8.79L16.91 8.79"/></g>
                                            </svg>
                                        </div>
                                        <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.sidebar.options.default') }}</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Topbar Style --}}
                    @if ($showTopbarSection)
                        <div class="ft-section">
                            <div class="ft-section-head">
                                <span class="ft-label">{{ __('filament-tweak::tweak.sections.topbar.label') }}</span>
                                <button x-show="prefs.topbar !== (config.defaults.topbar || 'default')" x-on:click="set('topbar', config.defaults.topbar || 'default')" type="button" class="ft-mini-reset" title="{{ __('filament-tweak::tweak.sections.topbar.reset') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ft-icon-xs"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                </button>
                            </div>
                            <div class="ft-grid-3">
                                {{-- Default --}}
                                <button type="button" x-on:click="set('topbar', 'default')" :data-state="prefs.topbar === 'default' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <rect x="2" y="2" width="75.86" height="47.14" rx="3" opacity="0.14" stroke="none"/>
                                            <rect x="2" y="2" width="75.86" height="10" rx="2" opacity="0.8" stroke="none"/>
                                            <rect x="8" y="18" width="63.86" height="25" rx="2" opacity="0.3" stroke="none"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.topbar.options.default') }}</span>
                                </button>

                                {{-- Glass --}}
                                <button type="button" x-on:click="set('topbar', 'glass')" :data-state="prefs.topbar === 'glass' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <rect x="2" y="2" width="75.86" height="47.14" rx="3" opacity="0.14" stroke="none"/>
                                            <rect x="8" y="8" width="63.86" height="35" rx="2" opacity="0.35" stroke="none"/>
                                            <rect x="2" y="2" width="75.86" height="11" rx="2" opacity="0.45" stroke-width="1.5"/>
                                            <line x1="10" y1="7.5" x2="28" y2="7.5" stroke="#fff" stroke-width="2" stroke-linecap="round" opacity="0.8"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.topbar.options.glass') }}</span>
                                </button>

                                {{-- Floating --}}
                                <button type="button" x-on:click="set('topbar', 'floating')" :data-state="prefs.topbar === 'floating' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <rect x="2" y="2" width="75.86" height="47.14" rx="3" opacity="0.14" stroke="none"/>
                                            <rect x="7" y="6" width="65.86" height="9" rx="3.5" opacity="0.82" stroke="none"/>
                                            <rect x="7" y="20" width="65.86" height="23" rx="2.5" opacity="0.3" stroke="none"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.topbar.options.floating') }}</span>
                                </button>
                            </div>
                        </div>
                    @endif

                    {{-- Layout --}}
                    @if ($showLayoutSection)
                        <div class="ft-section">
                            <div class="ft-section-head">
                                <span class="ft-label">{{ __('filament-tweak::tweak.sections.layout.label') }}</span>
                                <button x-show="prefs.layout !== (config.defaults.layout || 'default')" x-on:click="set('layout', config.defaults.layout || 'default')" type="button" class="ft-mini-reset" title="{{ __('filament-tweak::tweak.sections.layout.reset') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ft-icon-xs"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                </button>
                            </div>
                            <div class="ft-grid-3">
                                {{-- Default --}}
                                <button type="button" x-on:click="set('layout', 'default')" :data-state="prefs.layout === 'default' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <path d="M39.22 15.99h-8.16c-.79 0-1.43-.67-1.43-1.5s.64-1.5 1.43-1.5h8.16c.79 0 1.43.67 1.43 1.5s-.64 1.5-1.43 1.5z" opacity="0.75"/>
                                            <rect x="29.63" y="18.39" width="16.72" height="2.73" rx="1.36" ry="1.36" opacity="0.5"/>
                                            <path d="M75.1 6.68v1.45c0 .63-.49 1.14-1.09 1.14H30.72c-.6 0-1.09-.51-1.09-1.14V6.68c0-.62.49-1.14 1.09-1.14h43.29c.6 0 1.09.52 1.09 1.14z" opacity="0.9"/>
                                            <rect x="29.63" y="24.22" width="21.8" height="19.95" rx="2.11" ry="2.11" opacity="0.4"/>
                                            <g><rect x="61.06" y="38.15" width="2.01" height="3.42" rx="0.33" opacity="0.32"/><rect x="56.78" y="34.99" width="2.01" height="6.58" rx="0.33" opacity="0.44"/><rect x="65.17" y="32.86" width="2.01" height="8.7" rx="0.33" opacity="0.53"/><rect x="69.55" y="29.17" width="2.01" height="12.4" rx="0.33" opacity="0.66"/></g>
                                            <g opacity="0.5"><circle cx="63.17" cy="18.63" r="7.5"/></g>
                                            <g opacity="0.74"><path d="M64.05 18.13l3.38-5.67c.93.64 1.7 1.48 2.26 2.47.56.98.89 2.08.96 3.21h-6.6z"/></g>
                                            <g><rect x="5.84" y="5.02" width="19.14" height="40" rx="2" ry="2" opacity="0.8"/><g stroke="#fff" stroke-linecap="round"><path fill="none" opacity="0.72" stroke-width="2px" d="M9.02 17.39L21.25 17.39"/><path fill="none" opacity="0.48" stroke-width="2px" d="M9.02 24.6L19.54 24.6"/><path fill="none" opacity="0.55" stroke-width="2px" d="M9.02 20.88L18.4 20.88"/><circle cx="10.98" cy="9.91" r="2.54" fill="#fff" opacity="0.8"/><path fill="none" opacity="0.8" stroke-width="2px" d="M15.53 8.65L21.25 8.65"/><path fill="none" opacity="0.6" d="M15.32 11.3L20.38 11.3"/></g></g>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.layout.options.default') }}</span>
                                </button>

                                {{-- Compact --}}
                                <button type="button" x-on:click="set('layout', 'compact')" :data-state="prefs.layout === 'compact' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <rect x="5.84" y="5.2" width="4" height="40" rx="2" ry="2"/>
                                            <g stroke="#fff" stroke-linecap="round"><path fill="none" opacity="0.66" stroke-width="2px" d="M7.26 11.56L8.37 11.56"/><path fill="none" opacity="0.51" stroke-width="2px" d="M7.26 14.49L8.37 14.49"/><path fill="none" opacity="0.52" stroke-width="2px" d="M7.26 17.39L8.37 17.39"/><circle cx="7.81" cy="7.25" r="1.16" fill="#fff" opacity="0.8"/></g>
                                            <path fill="none" opacity="0.75" stroke-linecap="round" stroke-width="3px" d="M15.81 14.49L22.89 14.49"/>
                                            <rect x="14.93" y="18.39" width="22.19" height="2.73" rx="0.64" opacity="0.5"/>
                                            <rect x="14.93" y="5.89" width="59.16" height="2.73" rx="0.64" opacity="0.9"/>
                                            <rect x="14.93" y="24.22" width="32.68" height="19.95" rx="2.11" opacity="0.4"/>
                                            <g><rect x="59.05" y="38.15" width="2.01" height="3.42" rx="0.33" opacity="0.32"/><rect x="54.78" y="34.99" width="2.01" height="6.58" rx="0.33" opacity="0.44"/><rect x="63.17" y="32.86" width="2.01" height="8.7" rx="0.33" opacity="0.53"/><rect x="67.54" y="29.17" width="2.01" height="12.4" rx="0.33" opacity="0.66"/></g>
                                            <g opacity="0.5"><circle cx="62.16" cy="18.63" r="7.5"/></g>
                                            <g opacity="0.74"><path d="M63.04 18.13l3.38-5.67c.93.64 1.7 1.48 2.26 2.47.56.98.89 2.08.96 3.21h-6.6z"/></g>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.layout.options.compact') }}</span>
                                </button>

                                {{-- Full layout --}}
                                <button type="button" x-on:click="set('layout', 'full')" :data-state="prefs.layout === 'full' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <path fill="none" opacity="0.75" stroke-linecap="round" stroke-width="3px" d="M6.85 14.49L15.02 14.49"/>
                                            <rect x="5.84" y="18.39" width="25.6" height="2.73" rx="0.64" opacity="0.5"/>
                                            <rect x="5.84" y="5.89" width="68.26" height="2.73" rx="0.64" opacity="0.9"/>
                                            <rect x="5.84" y="24.22" width="37.71" height="19.95" rx="2.11" opacity="0.4"/>
                                            <g><rect x="59.05" y="38.15" width="2.01" height="3.42" rx="0.33" opacity="0.32"/><rect x="54.78" y="34.99" width="2.01" height="6.58" rx="0.33" opacity="0.44"/><rect x="63.17" y="32.86" width="2.01" height="8.7" rx="0.33" opacity="0.53"/><rect x="67.54" y="29.17" width="2.01" height="12.4" rx="0.33" opacity="0.66"/></g>
                                            <g opacity="0.5"><circle cx="62.16" cy="18.63" r="7.5"/></g>
                                            <g opacity="0.74"><path d="M63.04 18.13l3.38-5.67c.93.64 1.7 1.48 2.26 2.47.56.98.89 2.08.96 3.21h-6.6z"/></g>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.layout.options.full') }}</span>
                                </button>
                            </div>
                        </div>
                    @endif

                    {{-- Density --}}
                    @if ($showDensitySection)
                        <div class="ft-section">
                            <div class="ft-section-head">
                                <span class="ft-label">{{ __('filament-tweak::tweak.sections.density.label') }}</span>
                                <button x-show="prefs.density !== (config.defaults.density || 'default')" x-on:click="set('density', config.defaults.density || 'default')" type="button" class="ft-mini-reset" title="{{ __('filament-tweak::tweak.sections.density.reset') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ft-icon-xs"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                </button>
                            </div>
                            <div class="ft-grid-3">
                                {{-- Compact --}}
                                <button type="button" x-on:click="set('density', 'compact')" :data-state="prefs.density === 'compact' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <rect x="2" y="2" width="75.86" height="47.14" rx="3" opacity="0.14" stroke="none"/>
                                            <rect x="8" y="8" width="63.86" height="4.5" rx="1.5" opacity="0.8" stroke="none"/>
                                            <rect x="8" y="15.5" width="63.86" height="4.5" rx="1.5" opacity="0.55" stroke="none"/>
                                            <rect x="8" y="23" width="63.86" height="4.5" rx="1.5" opacity="0.55" stroke="none"/>
                                            <rect x="8" y="30.5" width="63.86" height="4.5" rx="1.5" opacity="0.55" stroke="none"/>
                                            <rect x="8" y="38" width="48" height="4.5" rx="1.5" opacity="0.4" stroke="none"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.density.options.compact') }}</span>
                                </button>

                                {{-- Default --}}
                                <button type="button" x-on:click="set('density', 'default')" :data-state="prefs.density === 'default' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <rect x="2" y="2" width="75.86" height="47.14" rx="3" opacity="0.14" stroke="none"/>
                                            <rect x="8" y="9" width="63.86" height="7" rx="2" opacity="0.8" stroke="none"/>
                                            <rect x="8" y="21.5" width="63.86" height="7" rx="2" opacity="0.55" stroke="none"/>
                                            <rect x="8" y="34" width="52" height="7" rx="2" opacity="0.45" stroke="none"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.density.options.default') }}</span>
                                </button>

                                {{-- Comfortable --}}
                                <button type="button" x-on:click="set('density', 'comfortable')" :data-state="prefs.density === 'comfortable' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <rect x="2" y="2" width="75.86" height="47.14" rx="3" opacity="0.14" stroke="none"/>
                                            <rect x="8" y="9" width="63.86" height="13" rx="2.5" opacity="0.75" stroke="none"/>
                                            <rect x="8" y="28" width="63.86" height="13" rx="2.5" opacity="0.48" stroke="none"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.density.options.comfortable') }}</span>
                                </button>
                            </div>
                        </div>
                    @endif

                    {{-- Content Width --}}
                    @if ($showWidthSection)
                        <div class="ft-section">
                            <div class="ft-section-head">
                                <span class="ft-label">{{ __('filament-tweak::tweak.sections.width.label') }}</span>
                                <button x-show="prefs.width !== (config.defaults.width || 'default')" x-on:click="set('width', config.defaults.width || 'default')" type="button" class="ft-mini-reset" title="{{ __('filament-tweak::tweak.sections.width.reset') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ft-icon-xs"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                </button>
                            </div>
                            <div class="ft-grid-3">
                                {{-- Centered (Default) --}}
                                <button type="button" x-on:click="set('width', 'default')" :data-state="prefs.width === 'default' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <rect x="2" y="2" width="75.86" height="47.14" rx="3" opacity="0.14" stroke="none"/>
                                            <rect x="2" y="2" width="75.86" height="7" rx="2" opacity="0.28" stroke="none"/>
                                            <rect x="19" y="14" width="41.86" height="9" rx="2" opacity="0.75" stroke="none"/>
                                            <rect x="19" y="26.5" width="41.86" height="17" rx="2" opacity="0.45" stroke="none"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.width.options.default') }}</span>
                                </button>

                                {{-- Full width --}}
                                <button type="button" x-on:click="set('width', 'full')" :data-state="prefs.width === 'full' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <rect x="2" y="2" width="75.86" height="47.14" rx="3" opacity="0.14" stroke="none"/>
                                            <rect x="2" y="2" width="75.86" height="7" rx="2" opacity="0.28" stroke="none"/>
                                            <rect x="6" y="14" width="67.86" height="9" rx="2" opacity="0.75" stroke="none"/>
                                            <rect x="6" y="26.5" width="67.86" height="17" rx="2" opacity="0.45" stroke="none"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.width.options.full') }}</span>
                                </button>
                            </div>
                        </div>
                    @endif

                    {{-- Direction --}}
                    @if ($showDirectionSection)
                        <div class="ft-section">
                            <div class="ft-section-head">
                                <span class="ft-label">{{ __('filament-tweak::tweak.sections.direction.label') }}</span>
                                <button x-show="prefs.dir !== (config.defaults.dir || 'ltr')" x-on:click="set('dir', config.defaults.dir || 'ltr')" type="button" class="ft-mini-reset" title="{{ __('filament-tweak::tweak.sections.direction.reset') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ft-icon-xs"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                </button>
                            </div>
                            <div class="ft-grid-3">
                                {{-- LTR --}}
                                <button type="button" x-on:click="set('dir', 'ltr')" :data-state="prefs.dir === 'ltr' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic">
                                            <path d="M23.42.51h51.92c2.21 0 4 1.79 4 4v42.18c0 2.21-1.79 4-4 4H23.42s-.04-.02-.04-.04V.55s.02-.04.04-.04z" opacity="0.15"/>
                                            <path fill="none" opacity="0.72" stroke-linecap="round" stroke-width="2px" d="M5.56 14.88L17.78 14.88"/>
                                            <path fill="none" opacity="0.48" stroke-linecap="round" stroke-width="2px" d="M5.56 22.09L16.08 22.09"/>
                                            <path fill="none" opacity="0.55" stroke-linecap="round" stroke-width="2px" d="M5.56 18.38L14.93 18.38"/>
                                            <g stroke-linecap="round"><circle cx="7.51" cy="7.4" r="2.54" opacity="0.8"/><path fill="none" opacity="0.8" stroke-width="2px" d="M12.06 6.14L17.78 6.14"/><path fill="none" opacity="0.6" d="M11.85 8.79L16.91 8.79"/></g>
                                            <path fill="none" opacity="0.62" stroke-linecap="round" stroke-width="3px" d="M29.41 7.4L34.67 7.4"/>
                                            <rect x="28.76" y="11.21" width="26.03" height="2.73" rx="0.64" opacity="0.44"/>
                                            <rect x="28.76" y="17.01" width="44.25" height="13.48" rx="0.64" opacity="0.3"/>
                                            <rect x="28.76" y="33.57" width="44.25" height="4.67" rx="0.64" opacity="0.21"/>
                                            <rect x="28.76" y="41.32" width="36.21" height="4.67" rx="0.64" opacity="0.3"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.direction.options.ltr') }}</span>
                                </button>

                                {{-- RTL --}}
                                <button type="button" x-on:click="set('dir', 'rtl')" :data-state="prefs.dir === 'rtl' ? 'checked' : 'unchecked'" class="ft-item">
                                    <div class="ft-thumb">
                                        <span class="ft-check-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.86 51.14" class="ft-svg ft-svg-dynamic ft-flip-x">
                                            <path d="M23.42.51h51.92c2.21 0 4 1.79 4 4v42.18c0 2.21-1.79 4-4 4H23.42s-.04-.02-.04-.04V.55s.02-.04.04-.04z" opacity="0.15"/>
                                            <path fill="none" opacity="0.72" stroke-linecap="round" stroke-width="2px" d="M5.56 14.88L17.78 14.88"/>
                                            <path fill="none" opacity="0.48" stroke-linecap="round" stroke-width="2px" d="M5.56 22.09L16.08 22.09"/>
                                            <path fill="none" opacity="0.55" stroke-linecap="round" stroke-width="2px" d="M5.56 18.38L14.93 18.38"/>
                                            <g stroke-linecap="round"><circle cx="7.51" cy="7.4" r="2.54" opacity="0.8"/><path fill="none" opacity="0.8" stroke-width="2px" d="M12.06 6.14L17.78 6.14"/><path fill="none" opacity="0.6" d="M11.85 8.79L16.91 8.79"/></g>
                                            <path fill="none" opacity="0.62" stroke-linecap="round" stroke-width="3px" d="M29.41 7.4L34.67 7.4"/>
                                            <rect x="28.76" y="11.21" width="26.03" height="2.73" rx="0.64" opacity="0.44"/>
                                            <rect x="28.76" y="17.01" width="44.25" height="13.48" rx="0.64" opacity="0.3"/>
                                            <rect x="28.76" y="33.57" width="44.25" height="4.67" rx="0.64" opacity="0.21"/>
                                            <rect x="28.76" y="41.32" width="36.21" height="4.67" rx="0.64" opacity="0.3"/>
                                        </svg>
                                    </div>
                                    <span class="ft-item-label">{{ __('filament-tweak::tweak.sections.direction.options.rtl') }}</span>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="ft-drawer-footer">
            @if ($showCopyConfig)
                <x-filament::button
                    type="button"
                    color="gray"
                    outlined
                    x-on:click="copyPhpConfig()"
                    class="ft-copy-btn"
                >
                    <span x-show="!copied">{{ __('filament-tweak::tweak.copy_config') }}</span>
                    <span x-show="copied" x-cloak>{{ __('filament-tweak::tweak.copied') }}</span>
                </x-filament::button>
            @endif

            <x-filament::button
                type="button"
                color="danger"
                x-on:click="resetAll()"
                class="ft-reset-btn"
            >
                {{ __('filament-tweak::tweak.reset') }}
            </x-filament::button>
        </div>
    </aside>

    {{-- Compact Sidebar Tooltip --}}
    <div
        x-show="tooltip.show"
        x-cloak
        x-transition.opacity.duration.100ms
        class="ft-tooltip"
        :style="tooltip.isRtl
            ? `top: ${tooltip.top}px; right: ${tooltip.right}px;`
            : `top: ${tooltip.top}px; left: ${tooltip.left}px;`"
        role="tooltip"
    >
        <span x-text="tooltip.text"></span>
    </div>
</div>

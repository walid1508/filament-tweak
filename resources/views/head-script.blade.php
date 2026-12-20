@if (filled($cspNonce = \Illuminate\Support\Facades\Vite::cspNonce()))
<script nonce="{{ $cspNonce }}">
@else
<script>
@endif
    (function () {
        const storageKey = @js($storageKey ?? 'filament-tweak-preferences');
        const defaults = @js($defaults);
        const colors = @js($colors ?? []);
        const grayColors = @js($grayColors ?? []);
        const fonts = @js($fonts ?? []);
        const allowRtl = @js($allowRtl ?? true);
        const useSavedPreferences = @js($useSavedPreferences ?? true);
        const dbPrefs = @js($savedPrefs ?? null);

        let prefs = { ...defaults };

        if (useSavedPreferences) {
            if (dbPrefs) {
                prefs = { ...defaults, ...dbPrefs };
                try {
                    localStorage.setItem(storageKey, JSON.stringify(prefs));
                    if (dbPrefs.theme) {
                        localStorage.setItem('theme', dbPrefs.theme);
                    }
                } catch (e) {}
            } else {
                try {
                    const saved = localStorage.getItem(storageKey);
                    if (saved) {
                        prefs = { ...defaults, ...JSON.parse(saved) };
                    }
                } catch (e) {}
            }
        }

        const root = document.documentElement;
        root.dataset.ftSidebar = prefs.sidebar || defaults.sidebar || 'default';
        root.dataset.ftTopbar = prefs.topbar || defaults.topbar || 'default';
        root.dataset.ftLayout = prefs.layout || defaults.layout || 'default';
        root.dataset.ftDensity = prefs.density || defaults.density || 'default';
        root.dataset.ftRadius = prefs.radius || defaults.radius || 'md';
        root.dataset.ftWidth = prefs.width || defaults.width || 'default';
        root.dataset.ftFontScale = prefs.fontScale || defaults.fontScale || 'md';

        if (allowRtl && (prefs.dir === 'rtl' || prefs.dir === 'ltr')) {
            root.setAttribute('dir', prefs.dir);
        }

        const colorKey = prefs.color || defaults.color || 'default';
        if (colorKey !== 'default' && colors[colorKey]) {
            Object.entries(colors[colorKey]).forEach(function ([shade, value]) {
                root.style.setProperty('--primary-' + shade, value);
            });
        }

        const grayKey = prefs.gray || defaults.gray || 'default';
        if (grayKey !== 'default' && grayColors[grayKey]) {
            Object.entries(grayColors[grayKey]).forEach(function ([shade, value]) {
                root.style.setProperty('--gray-' + shade, value);
            });
        }

        const fontKey = prefs.font || defaults.font || 'default';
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
        }
    })();
</script>

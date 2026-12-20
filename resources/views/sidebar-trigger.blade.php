@php
    use Filament\Support\Icons\Heroicon;

    $shortcutKey = $shortcut ?? null;
    $onlyInFull = $onlyInFullLayout ?? true;
    $label = $shortcutKey
        ? __('filament-tweak::tweak.sidebar_toggle.title_with_shortcut', ['shortcut' => 'Ctrl+' . strtoupper($shortcutKey)])
        : __('filament-tweak::tweak.sidebar_toggle.aria_label');
@endphp

<x-filament::icon-button
    color="gray"
    :icon="Heroicon::OutlinedBars3BottomLeft"
    :label="$label"
    :tooltip="$label"
    x-data
    x-on:click="if (window.innerWidth >= 1024) $dispatch('ft-toggle-sidebar')"
    @class([
        'ft-sidebar-restore',
        'ft-sidebar-restore-full-only' => $onlyInFull,
        'ft-sidebar-restore-always' => ! $onlyInFull,
    ])
/>

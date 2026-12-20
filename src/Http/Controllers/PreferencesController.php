<?php

declare(strict_types=1);

namespace Walid1508\FilamentTweak\Http\Controllers;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Walid1508\FilamentTweak\FilamentTweakPlugin;
use Walid1508\FilamentTweak\Models\FilamentTweakPreference;

class PreferencesController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $panel = Filament::getCurrentPanel();

        if ($panel === null) {
            return response()->json(['status' => 'ignored'], 403);
        }

        $user = $panel->auth()->user();

        if (! $user instanceof Model) {
            return response()->json(['status' => 'ignored'], 403);
        }

        $plugin = $panel->hasPlugin('filament-tweak')
            ? $panel->getPlugin('filament-tweak')
            : null;

        if ($plugin instanceof FilamentTweakPlugin && (! $plugin->isVisible())) {
            return response()->json(['status' => 'ignored'], 403);
        }

        $config = $plugin instanceof FilamentTweakPlugin ? $plugin->getConfig() : null;
        $sections = $config['sections'] ?? [];
        $defaults = $config['defaults'] ?? [];

        $allowedSidebarVariants = $plugin instanceof FilamentTweakPlugin
            ? (($sections['sidebar'] ?? true) ? $plugin->getSidebarVariants() : [$defaults['sidebar'] ?? 'default'])
            : ['default', 'inset', 'floating'];

        $allowedTopbarStyles = ($sections['topbar'] ?? true)
            ? ['default', 'glass', 'floating']
            : [$defaults['topbar'] ?? 'default'];

        $allowedLayouts = ($sections['layout'] ?? true)
            ? ['default', 'compact', 'full']
            : [$defaults['layout'] ?? 'default'];

        $allowedDirections = ($plugin instanceof FilamentTweakPlugin && (! $plugin->allowsRtl()))
            ? [$defaults['dir'] ?? 'ltr']
            : ['ltr', 'rtl'];

        $allowedDensities = ($sections['density'] ?? true)
            ? ['compact', 'default', 'comfortable']
            : [$defaults['density'] ?? 'default'];

        $allowedRadii = ($sections['radius'] ?? true)
            ? ['none', 'sm', 'md', 'lg', 'xl']
            : [$defaults['radius'] ?? 'md'];

        $allowedWidths = ($sections['contentWidth'] ?? true)
            ? ['default', 'full']
            : [$defaults['width'] ?? 'default'];

        $allowedFontScales = ($sections['fontScale'] ?? true)
            ? ['sm', 'md', 'lg']
            : [$defaults['fontScale'] ?? 'md'];

        $allowedColors = $plugin instanceof FilamentTweakPlugin
            ? ['default', ...array_keys($plugin->getColors())]
            : ['default'];

        $allowedGrays = $plugin instanceof FilamentTweakPlugin
            ? ['default', ...array_keys($plugin->getGrayColors())]
            : ['default'];

        $allowedFonts = $plugin instanceof FilamentTweakPlugin
            ? ['default', ...array_keys($plugin->getFonts())]
            : ['default'];

        $validated = $request->validate([
            'sidebar' => ['required', 'string', Rule::in($allowedSidebarVariants)],
            'topbar' => ['nullable', 'string', Rule::in($allowedTopbarStyles)],
            'layout' => ['required', 'string', Rule::in($allowedLayouts)],
            'dir' => ['required', 'string', Rule::in($allowedDirections)],
            'theme' => ['nullable', 'string', Rule::in(['system', 'light', 'dark'])],
            'density' => ['nullable', 'string', Rule::in($allowedDensities)],
            'radius' => ['nullable', 'string', Rule::in($allowedRadii)],
            'width' => ['nullable', 'string', Rule::in($allowedWidths)],
            'fontScale' => ['nullable', 'string', Rule::in($allowedFontScales)],
            'font' => ['nullable', 'string', Rule::in($allowedFonts)],
            'color' => ['nullable', 'string', Rule::in($allowedColors)],
            'gray' => ['nullable', 'string', Rule::in($allowedGrays)],
        ]);

        FilamentTweakPreference::query()->updateOrCreate(
            [
                'user_type' => $user->getMorphClass(),
                'user_id' => $user->getKey(),
                'panel_id' => $panel->getId(),
            ],
            [
                'preferences' => $validated,
            ],
        );

        return response()->json(['status' => 'saved']);
    }
}

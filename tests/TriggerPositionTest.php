<?php

use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Walid1508\FilamentTweak\Enums\TriggerPosition;
use Walid1508\FilamentTweak\FilamentTweakPlugin;

it('positions the trigger next to the avatar on the topbar by default', function (): void {
    $plugin = FilamentTweakPlugin::make();

    expect($plugin->getTriggerPosition())->toBe(TriggerPosition::Topbar)
        ->and($plugin->getTriggerRenderHook())->toBe(PanelsRenderHook::USER_MENU_BEFORE)
        ->and($plugin->getTriggerCssClass())->toBe('ft-trigger-topbar')
        ->and($plugin->getConfig()['triggerPosition'])->toBe('topbar');
});

it('supports preset trigger positions as enum or string', function (TriggerPosition | string $input, TriggerPosition $expectedEnum, string $expectedHook, string $expectedClass): void {
    $plugin = FilamentTweakPlugin::make()->triggerPosition($input);

    expect($plugin->getTriggerPosition())->toBe($expectedEnum)
        ->and($plugin->getTriggerRenderHook())->toBe($expectedHook)
        ->and($plugin->getTriggerCssClass())->toBe($expectedClass)
        ->and($plugin->getConfig()['triggerPosition'])->toBe($expectedEnum->value);
})->with([
    'topbar enum' => [TriggerPosition::Topbar, TriggerPosition::Topbar, PanelsRenderHook::USER_MENU_BEFORE, 'ft-trigger-topbar'],
    'topbar string' => ['topbar', TriggerPosition::Topbar, PanelsRenderHook::USER_MENU_BEFORE, 'ft-trigger-topbar'],
    'topbar-after enum' => [TriggerPosition::TopbarAfter, TriggerPosition::TopbarAfter, PanelsRenderHook::USER_MENU_AFTER, 'ft-trigger-topbar'],
    'topbar-after string' => ['topbar-after', TriggerPosition::TopbarAfter, PanelsRenderHook::USER_MENU_AFTER, 'ft-trigger-topbar'],
    'sidebar enum' => [TriggerPosition::Sidebar, TriggerPosition::Sidebar, PanelsRenderHook::SIDEBAR_FOOTER, 'ft-trigger-topbar'],
    'sidebar string' => ['sidebar', TriggerPosition::Sidebar, PanelsRenderHook::SIDEBAR_FOOTER, 'ft-trigger-topbar'],
    'floating enum' => [TriggerPosition::Floating, TriggerPosition::Floating, PanelsRenderHook::BODY_END, 'ft-trigger-floating ft-trigger-bottom-right'],
    'floating string' => ['floating', TriggerPosition::Floating, PanelsRenderHook::BODY_END, 'ft-trigger-floating ft-trigger-bottom-right'],
    'bottom-right' => ['bottom-right', TriggerPosition::BottomRight, PanelsRenderHook::BODY_END, 'ft-trigger-floating ft-trigger-bottom-right'],
    'bottom-left' => ['bottom-left', TriggerPosition::BottomLeft, PanelsRenderHook::BODY_END, 'ft-trigger-floating ft-trigger-bottom-left'],
    'top-right' => ['top-right', TriggerPosition::TopRight, PanelsRenderHook::BODY_END, 'ft-trigger-floating ft-trigger-top-right'],
    'top-left' => ['top-left', TriggerPosition::TopLeft, PanelsRenderHook::BODY_END, 'ft-trigger-floating ft-trigger-top-left'],
]);

it('allows developers to position the trigger on any custom render hook', function (): void {
    $pluginViaPosition = FilamentTweakPlugin::make()
        ->triggerPosition(PanelsRenderHook::GLOBAL_SEARCH_BEFORE);

    expect($pluginViaPosition->getTriggerPosition())->toBe(PanelsRenderHook::GLOBAL_SEARCH_BEFORE)
        ->and($pluginViaPosition->getTriggerRenderHook())->toBe(PanelsRenderHook::GLOBAL_SEARCH_BEFORE)
        ->and($pluginViaPosition->getTriggerCssClass())->toBe('ft-trigger-topbar')
        ->and($pluginViaPosition->getConfig()['triggerPosition'])->toBe(PanelsRenderHook::GLOBAL_SEARCH_BEFORE);

    $pluginViaRenderHook = FilamentTweakPlugin::make()
        ->triggerRenderHook(PanelsRenderHook::SIDEBAR_NAV_END);

    expect($pluginViaRenderHook->getTriggerPosition())->toBe(PanelsRenderHook::SIDEBAR_NAV_END)
        ->and($pluginViaRenderHook->getTriggerRenderHook())->toBe(PanelsRenderHook::SIDEBAR_NAV_END)
        ->and($pluginViaRenderHook->getTriggerCssClass())->toBe('ft-trigger-topbar');
});

it('registers the trigger and drawer on their respective panel render hooks', function (): void {
    $panel = Panel::make()
        ->id('admin')
        ->path('admin')
        ->plugin(FilamentTweakPlugin::make());

    $panel->register();
    $panel->boot();

    $triggerHtml = FilamentView::renderHook(PanelsRenderHook::USER_MENU_BEFORE)->toHtml();
    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($triggerHtml)
        ->toContain('ft-trigger-topbar')
        ->toContain('ft-open-drawer')
        ->not->toContain('ft-drawer');

    expect($drawerHtml)
        ->toContain('ft-drawer')
        ->toContain('x-on:ft-open-drawer.window')
        ->not->toContain('ft-trigger-floating');
});

it('renders a floating trigger in body end when configured as floating', function (): void {
    $panel = Panel::make()
        ->id('floating-admin')
        ->path('floating-admin')
        ->plugin(
            FilamentTweakPlugin::make()
                ->triggerPosition(TriggerPosition::BottomLeft),
        );

    $panel->register();
    $panel->boot();

    $bodyEndHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($bodyEndHtml)
        ->toContain('ft-trigger-floating ft-trigger-bottom-left')
        ->toContain('ft-drawer');
});

it('renders the trigger on a custom render hook while keeping the drawer in body end', function (): void {
    $panel = Panel::make()
        ->id('custom-hook-admin')
        ->path('custom-hook-admin')
        ->plugin(
            FilamentTweakPlugin::make()
                ->triggerRenderHook(PanelsRenderHook::USER_MENU_AFTER),
        );

    $panel->register();
    $panel->boot();

    $customHookHtml = FilamentView::renderHook(PanelsRenderHook::USER_MENU_AFTER)->toHtml();
    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($customHookHtml)
        ->toContain('ft-trigger-topbar')
        ->toContain('ft-open-drawer')
        ->not->toContain('ft-drawer');

    expect($drawerHtml)
        ->toContain('ft-drawer');
});

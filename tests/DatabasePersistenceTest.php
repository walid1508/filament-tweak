<?php

use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Js;
use Walid1508\FilamentTweak\FilamentTweakPlugin;
use Walid1508\FilamentTweak\Http\Controllers\PreferencesController;
use Walid1508\FilamentTweak\Models\FilamentTweakPreference;
use Walid1508\FilamentTweak\Tests\Fixtures\User;

function createTestUser(string $email = 'test@example.com'): User
{
    return User::query()->create([
        'name' => 'Test User',
        'email' => $email,
        'password' => bcrypt('password'),
    ]);
}

function registerPanelWithRoutes(Panel $panel): void
{
    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    $domains = $panel->getDomains();
    $hasMultipleDomains = count($domains) > 1;

    foreach (empty($domains) ? [null] : $domains as $domain) {
        $namePrefix = "filament.{$panel->getId()}." . ($hasMultipleDomains ? "{$domain}." : '');

        Route::name($namePrefix)
            ->domain($domain)
            ->prefix($panel->getPath())
            ->middleware($panel->getAuthMiddleware())
            ->group(function () use ($panel): void {
                foreach ($panel->getAuthenticatedRoutes() as $routes) {
                    $routes($panel);
                }
            });
    }

    app('router')->getRoutes()->refreshNameLookups();
    app('router')->getRoutes()->refreshActionLookups();

    $panel->boot();
}

it('casts preferences to array and resolves the morph user relation on the model', function (): void {
    $user = createTestUser();

    $record = FilamentTweakPreference::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'panel_id' => 'admin',
        'preferences' => [
            'sidebar' => 'floating',
            'layout' => 'compact',
            'dir' => 'rtl',
            'theme' => 'dark',
        ],
    ]);

    $fresh = FilamentTweakPreference::query()->find($record->getKey());

    expect($fresh)->not->toBeNull()
        ->and($fresh->preferences)->toBe([
            'sidebar' => 'floating',
            'layout' => 'compact',
            'dir' => 'rtl',
            'theme' => 'dark',
        ])
        ->and($fresh->user)->toBeInstanceOf(User::class)
        ->and($fresh->user->getKey())->toBe($user->getKey());
});

it('enforces a unique constraint per user and panel while allowing multiple panels', function (): void {
    $user = createTestUser();

    FilamentTweakPreference::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'panel_id' => 'admin',
        'preferences' => ['sidebar' => 'inset'],
    ]);

    // Different panel for same user is allowed
    FilamentTweakPreference::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'panel_id' => 'app',
        'preferences' => ['sidebar' => 'floating'],
    ]);

    expect(FilamentTweakPreference::query()->count())->toBe(2);

    // Duplicate user + panel must fail
    expect(fn () => FilamentTweakPreference::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'panel_id' => 'admin',
        'preferences' => ['sidebar' => 'default'],
    ]))->toThrow(QueryException::class);
});

it('returns null from getUserPreferences when database persistence is disabled or user is guest', function (): void {
    $user = createTestUser();

    FilamentTweakPreference::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'panel_id' => 'admin',
        'preferences' => ['sidebar' => 'floating'],
    ]);

    $panel = Panel::make()->id('admin')->path('admin');
    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    $this->actingAs($user);

    expect(FilamentTweakPlugin::make()->getUserPreferences($panel))->toBeNull();

    auth()->logout();

    expect(FilamentTweakPlugin::make()->persistInDatabase()->getUserPreferences($panel))->toBeNull();
});

it('loads saved database preferences scoped to the current user and panel', function (): void {
    $user = createTestUser();
    $otherUser = createTestUser('other@example.com');

    FilamentTweakPreference::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'panel_id' => 'admin',
        'preferences' => [
            'sidebar' => 'inset',
            'layout' => 'compact',
            'dir' => 'rtl',
            'theme' => 'dark',
        ],
    ]);

    FilamentTweakPreference::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'panel_id' => 'billing',
        'preferences' => [
            'sidebar' => 'floating',
            'layout' => 'full',
            'dir' => 'ltr',
            'theme' => 'light',
        ],
    ]);

    FilamentTweakPreference::query()->create([
        'user_type' => $otherUser->getMorphClass(),
        'user_id' => $otherUser->getKey(),
        'panel_id' => 'admin',
        'preferences' => [
            'sidebar' => 'default',
            'layout' => 'default',
            'dir' => 'ltr',
            'theme' => 'system',
        ],
    ]);

    $plugin = FilamentTweakPlugin::make()->persistInDatabase();
    $adminPanel = Panel::make()->id('admin')->path('admin');
    $billingPanel = Panel::make()->id('billing')->path('billing');
    $emptyPanel = Panel::make()->id('support')->path('support');

    Filament::registerPanel($adminPanel);
    Filament::setCurrentPanel($adminPanel);

    $this->actingAs($user);

    expect($plugin->getUserPreferences($adminPanel))->toBe([
        'sidebar' => 'inset',
        'layout' => 'compact',
        'dir' => 'rtl',
        'theme' => 'dark',
    ])
        ->and($plugin->getUserPreferences($billingPanel))->toBe([
            'sidebar' => 'floating',
            'layout' => 'full',
            'dir' => 'ltr',
            'theme' => 'light',
        ])
        ->and($plugin->getUserPreferences($emptyPanel))->toBeNull();
});

it('does not register the preferences route when database persistence is disabled', function (): void {
    $panel = Panel::make()
        ->id('no-db-panel')
        ->path('no-db-panel')
        ->plugin(FilamentTweakPlugin::make());

    registerPanelWithRoutes($panel);

    expect(Route::has('filament.no-db-panel.filament-tweak.preferences.update'))->toBeFalse();

    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($drawerHtml)->toContain('saveUrl: null');
});

it('registers the authenticated preferences route and injects saveUrl and dbPrefs into views when enabled', function (): void {
    $user = createTestUser();

    FilamentTweakPreference::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'panel_id' => 'db-panel',
        'preferences' => [
            'sidebar' => 'floating',
            'layout' => 'compact',
            'dir' => 'rtl',
            'theme' => 'dark',
        ],
    ]);

    $panel = Panel::make()
        ->id('db-panel')
        ->path('db-panel')
        ->authMiddleware([Authenticate::class])
        ->plugin(FilamentTweakPlugin::make()->persistInDatabase());

    registerPanelWithRoutes($panel);

    $this->actingAs($user);

    expect(Route::has('filament.db-panel.filament-tweak.preferences.update'))->toBeTrue();

    $expectedUrl = route('filament.db-panel.filament-tweak.preferences.update');
    $expectedPrefs = [
        'sidebar' => 'floating',
        'layout' => 'compact',
        'dir' => 'rtl',
        'theme' => 'dark',
    ];
    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();
    $headHtml = FilamentView::renderHook(PanelsRenderHook::HEAD_START)->toHtml();

    expect($drawerHtml)
        ->toContain((string) Js::from($expectedUrl))
        ->toContain((string) Js::from($expectedPrefs));

    expect($headHtml)
        ->toContain((string) Js::from($expectedPrefs));
});

it('persists and updates user preferences via the preferences endpoint', function (): void {
    $user = createTestUser();

    $panel = Panel::make()
        ->id('save-panel')
        ->path('save-panel')
        ->authMiddleware([Authenticate::class])
        ->plugin(FilamentTweakPlugin::make()->persistInDatabase());

    registerPanelWithRoutes($panel);

    $url = route('filament.save-panel.filament-tweak.preferences.update');

    $this->actingAs($user)
        ->postJson($url, [
            'sidebar' => 'inset',
            'layout' => 'compact',
            'dir' => 'rtl',
            'theme' => 'dark',
        ])
        ->assertOk()
        ->assertExactJson(['status' => 'saved']);

    expect(FilamentTweakPreference::query()->count())->toBe(1);

    $record = FilamentTweakPreference::query()->first();

    expect($record->user_type)->toBe($user->getMorphClass())
        ->and($record->user_id)->toBe($user->getKey())
        ->and($record->panel_id)->toBe('save-panel')
        ->and($record->preferences)->toBe([
            'sidebar' => 'inset',
            'layout' => 'compact',
            'dir' => 'rtl',
            'theme' => 'dark',
        ]);

    // Subsequent update overwrites existing record instead of inserting a duplicate
    $this->actingAs($user)
        ->postJson($url, [
            'sidebar' => 'floating',
            'layout' => 'full',
            'dir' => 'ltr',
        ])
        ->assertOk()
        ->assertExactJson(['status' => 'saved']);

    expect(FilamentTweakPreference::query()->count())->toBe(1)
        ->and($record->fresh()->preferences)->toBe([
            'sidebar' => 'floating',
            'layout' => 'full',
            'dir' => 'ltr',
        ]);
});

it('validates preference payloads and rejects invalid values', function (array $payload, array $expectedErrorKeys): void {
    $user = createTestUser();

    $panel = Panel::make()
        ->id('validation-panel')
        ->path('validation-panel')
        ->authMiddleware([Authenticate::class])
        ->plugin(FilamentTweakPlugin::make()->persistInDatabase());

    registerPanelWithRoutes($panel);

    $url = route('filament.validation-panel.filament-tweak.preferences.update');

    $this->actingAs($user)
        ->postJson($url, $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($expectedErrorKeys);

    expect(FilamentTweakPreference::query()->count())->toBe(0);
})->with([
    'missing required fields' => [[], ['sidebar', 'layout', 'dir']],
    'invalid sidebar' => [['sidebar' => 'invalid', 'layout' => 'default', 'dir' => 'ltr'], ['sidebar']],
    'invalid layout' => [['sidebar' => 'default', 'layout' => 'wide', 'dir' => 'ltr'], ['layout']],
    'invalid dir' => [['sidebar' => 'default', 'layout' => 'default', 'dir' => 'up'], ['dir']],
    'invalid theme' => [['sidebar' => 'default', 'layout' => 'default', 'dir' => 'ltr', 'theme' => 'neon'], ['theme']],
]);

it('returns 403 ignored from PreferencesController when unauthenticated or without a current panel', function (): void {
    $controller = new PreferencesController;

    $request = Request::create('/admin/filament-tweak/preferences', 'POST', [
        'sidebar' => 'default',
        'layout' => 'default',
        'dir' => 'ltr',
    ]);

    // Unauthenticated + no current panel
    $response = $controller->update($request);

    expect($response->getStatusCode())->toBe(403)
        ->and($response->getData(true))->toBe(['status' => 'ignored']);

    // Authenticated user, but no current panel set
    $user = createTestUser();
    $this->actingAs($user);
    Filament::setCurrentPanel(null);

    $responseWithoutPanel = $controller->update($request);

    expect($responseWithoutPanel->getStatusCode())->toBe(403)
        ->and($responseWithoutPanel->getData(true))->toBe(['status' => 'ignored']);
});

it('validates against restricted sidebar variants and disabled rtl from the panel plugin', function (): void {
    $user = createTestUser();

    $panel = Panel::make()
        ->id('restricted-panel')
        ->path('restricted-panel')
        ->authMiddleware([Authenticate::class])
        ->plugin(
            FilamentTweakPlugin::make()
                ->sidebarVariants(['default', 'floating'])
                ->allowRtl(false)
                ->persistInDatabase(),
        );

    registerPanelWithRoutes($panel);

    $url = route('filament.restricted-panel.filament-tweak.preferences.update');

    $this->actingAs($user)
        ->postJson($url, [
            'sidebar' => 'inset',
            'layout' => 'default',
            'dir' => 'rtl',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['sidebar', 'dir']);

    $this->actingAs($user)
        ->postJson($url, [
            'sidebar' => 'floating',
            'layout' => 'compact',
            'dir' => 'ltr',
        ])
        ->assertOk()
        ->assertExactJson(['status' => 'saved']);
});

it('persists and validates extended preferences (density, radius, width, fontScale, color)', function (): void {
    $user = createTestUser();

    $panel = Panel::make()
        ->id('extended-prefs-panel')
        ->path('extended-prefs-panel')
        ->authMiddleware([Authenticate::class])
        ->plugin(
            FilamentTweakPlugin::make()
                ->colors(['brand' => '#6366f1'])
                ->persistInDatabase(),
        );

    registerPanelWithRoutes($panel);

    $url = route('filament.extended-prefs-panel.filament-tweak.preferences.update');

    // Reject unconfigured color/gray/font and invalid extended fields
    $this->actingAs($user)
        ->postJson($url, [
            'sidebar' => 'default',
            'topbar' => 'invalid-topbar',
            'layout' => 'default',
            'dir' => 'ltr',
            'density' => 'huge',
            'radius' => 'xxl',
            'width' => 'narrow',
            'fontScale' => 'xl',
            'font' => 'comic-sans',
            'color' => 'unknown-color',
            'gray' => 'unknown-gray',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['topbar', 'density', 'radius', 'width', 'fontScale', 'font', 'color', 'gray']);

    // Accept valid extended fields
    $this->actingAs($user)
        ->postJson($url, [
            'sidebar' => 'floating',
            'topbar' => 'glass',
            'layout' => 'compact',
            'dir' => 'ltr',
            'density' => 'compact',
            'radius' => 'lg',
            'width' => 'full',
            'fontScale' => 'sm',
            'font' => 'inter',
            'color' => 'brand',
            'gray' => 'slate',
            'theme' => 'dark',
        ])
        ->assertOk()
        ->assertExactJson(['status' => 'saved']);

    $record = FilamentTweakPreference::query()->first();

    expect($record->preferences)->toBe([
        'sidebar' => 'floating',
        'topbar' => 'glass',
        'layout' => 'compact',
        'dir' => 'ltr',
        'theme' => 'dark',
        'density' => 'compact',
        'radius' => 'lg',
        'width' => 'full',
        'fontScale' => 'sm',
        'font' => 'inter',
        'color' => 'brand',
        'gray' => 'slate',
    ]);
});

it('rejects preference updates with 403 when plugin visibility evaluates to false', function (): void {
    $user = createTestUser();

    $panel = Panel::make()
        ->id('hidden-plugin-panel')
        ->path('hidden-plugin-panel')
        ->authMiddleware([Authenticate::class])
        ->plugin(
            FilamentTweakPlugin::make()
                ->visible(false)
                ->persistInDatabase(),
        );

    registerPanelWithRoutes($panel);

    $url = route('filament.hidden-plugin-panel.filament-tweak.preferences.update');

    $this->actingAs($user)
        ->postJson($url, [
            'sidebar' => 'default',
            'layout' => 'default',
            'dir' => 'ltr',
        ])
        ->assertForbidden()
        ->assertExactJson(['status' => 'ignored']);

    expect(FilamentTweakPreference::query()->count())->toBe(0);
});

it('caches user preferences lookup across head script and drawer renders in a single query', function (): void {
    $user = createTestUser();

    FilamentTweakPreference::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'panel_id' => 'cached-query-panel',
        'preferences' => ['sidebar' => 'floating'],
    ]);

    $panel = Panel::make()
        ->id('cached-query-panel')
        ->path('cached-query-panel')
        ->authMiddleware([Authenticate::class])
        ->plugin(FilamentTweakPlugin::make()->persistInDatabase());

    registerPanelWithRoutes($panel);

    $this->actingAs($user);

    DB::flushQueryLog();
    DB::enableQueryLog();

    FilamentView::renderHook(PanelsRenderHook::HEAD_START)->toHtml();
    FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    $preferenceQueries = collect(DB::getQueryLog())
        ->filter(fn (array $entry): bool => str_contains($entry['query'], 'filament_tweak_preferences'));

    DB::disableQueryLog();

    expect($preferenceQueries)->toHaveCount(1);
});

it('rejects non-default values for disabled sections in PreferencesController', function (): void {
    $user = createTestUser();

    $panel = Panel::make()
        ->id('locked-sections-panel')
        ->path('locked-sections-panel')
        ->authMiddleware([Authenticate::class])
        ->plugin(
            FilamentTweakPlugin::make()
                ->sidebar(false)
                ->topbarStyle(false)
                ->layout(false)
                ->density(false)
                ->radius(false)
                ->contentWidth(false)
                ->fontScale(false)
                ->fonts(false)
                ->colors(false)
                ->grayColors(false)
                ->persistInDatabase(),
        );

    registerPanelWithRoutes($panel);

    $url = route('filament.locked-sections-panel.filament-tweak.preferences.update');

    $this->actingAs($user)
        ->postJson($url, [
            'sidebar' => 'floating',
            'topbar' => 'glass',
            'layout' => 'compact',
            'dir' => 'ltr',
            'density' => 'compact',
            'radius' => 'xl',
            'width' => 'full',
            'fontScale' => 'lg',
            'font' => 'inter',
            'color' => 'indigo',
            'gray' => 'slate',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['sidebar', 'topbar', 'layout', 'density', 'radius', 'width', 'fontScale', 'font', 'color', 'gray']);
});

it('omits saveUrl on unauthenticated pages and resolves domain-scoped routes on multi-domain panels', function (): void {
    $guestPanel = Panel::make()
        ->id('guest-save-url')
        ->path('guest-save-url')
        ->authMiddleware([Authenticate::class])
        ->plugin(FilamentTweakPlugin::make()->persistInDatabase());

    registerPanelWithRoutes($guestPanel);

    $guestDrawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();

    expect($guestDrawerHtml)->toContain('saveUrl: null');

    $user = createTestUser();
    $this->actingAs($user);

    $multiDomainPanel = Panel::make()
        ->id('multi-domain-panel')
        ->path('multi-domain-panel')
        ->domains(['app.example.com', 'admin.example.com'])
        ->authMiddleware([Authenticate::class])
        ->plugin(FilamentTweakPlugin::make()->persistInDatabase());

    registerPanelWithRoutes($multiDomainPanel);

    $drawerHtml = FilamentView::renderHook(PanelsRenderHook::BODY_END)->toHtml();
    $expectedUrl = route('filament.multi-domain-panel.app.example.com.filament-tweak.preferences.update');

    expect($drawerHtml)->toContain((string) Js::from($expectedUrl));
});

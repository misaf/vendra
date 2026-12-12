<?php

declare(strict_types=1);

use App\Providers\Filament\AdminPanelServiceProvider;
use Filament\Panel;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Http\Request;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;
use Misaf\VendraConsole\Providers\ConsolePanelServiceProvider;
use Misaf\VendraReseller\Providers\ResellerPanelServiceProvider;
use Misaf\VendraStore\Models\Store;
use Misaf\VendraUser\Models\User;
use Symfony\Component\HttpFoundation\Cookie;

it('uses a compact sidebar width', function (): void {
    $panel = new AdminPanelServiceProvider(app())->panel(Panel::make());

    expect($panel->getSidebarWidth())->toBe('14rem');
});

it('uses dedicated domains and root paths for central panels', function (): void {
    config()->set('app.url', 'https://vendra.test');

    $resellerPanel = new ResellerPanelServiceProvider(app())->panel(Panel::make());
    $consolePanel = new ConsolePanelServiceProvider(app())->panel(Panel::make());

    expect($resellerPanel->getDomains())->toBe(['reseller.vendra.test'])
        ->and($resellerPanel->getPath())->toBeEmpty()
        ->and($resellerPanel->getAuthGuard())->toBe('reseller')
        ->and($resellerPanel->getAuthPasswordBroker())->toBe('reseller')
        ->and($consolePanel->getDomains())->toBe(['console.vendra.test'])
        ->and($consolePanel->getPath())->toBeEmpty()
        ->and($consolePanel->getAuthGuard())->toBe('console')
        ->and($consolePanel->getAuthPasswordBroker())->toBe('console')
        ->and(config('session.domain'))->toBeNull();
});

it('issues host-only session cookies for central panels', function (string $url): void {
    $sessionCookie = collect($this->get($url)->headers->getCookies())
        ->first(fn (Cookie $cookie): bool => $cookie->getName() === config('session.cookie'));

    expect($sessionCookie)->not->toBeNull()
        ->and($sessionCookie?->getDomain())->toBeNull();
})->with([
    'console' => 'https://console.vendra.test/login',
    'reseller' => 'https://reseller.vendra.test/login',
]);

it('requires a CSRF token for Livewire updates outside the testing environment', function (): void {
    $environment = app()->environment();
    app()->instance('env', 'production');

    try {
        $this->post('https://console.vendra.test'.route('default-livewire.update', absolute: false), [], [
            'Sec-Fetch-Site' => 'cross-site',
        ])->assertStatus(419);
    } finally {
        app()->instance('env', $environment);
    }
});

it('does not exempt the former Livewire path from CSRF protection', function (): void {
    Route::post('/livewire/csrf-probe', fn (): string => 'accepted')->middleware('web');
    $environment = app()->environment();
    app()->instance('env', 'production');

    try {
        $this->post('https://console.vendra.test/livewire/csrf-probe', [], [
            'Sec-Fetch-Site' => 'cross-site',
        ])->assertStatus(419);

        $this->withSession(['_token' => 'valid-token'])
            ->post('https://console.vendra.test/livewire/csrf-probe', ['_token' => 'valid-token'], [
                'Sec-Fetch-Site' => 'cross-site',
            ])->assertOk();
    } finally {
        app()->instance('env', $environment);
    }
});

it('generates central panel assets from the current panel domain', function (string $url, string $origin): void {
    $this->get($url)
        ->assertSuccessful()
        ->assertSee($origin.'/images/vendra-logo.svg', escape: false)
        ->assertSee('src="'.$origin.'/livewire-', escape: false)
        ->assertSee('data-update-uri="'.$origin.'/livewire-', escape: false);

    expect(config('app.url'))->toBe('https://vendra.test')
        ->and(config('app.asset_url'))->toBeNull()
        ->and(asset('images/vendra-logo.svg'))->toBe('https://vendra.test/images/vendra-logo.svg');
})->with([
    'console' => ['https://console.vendra.test/login', 'https://console.vendra.test'],
    'reseller' => ['https://reseller.vendra.test/login', 'https://reseller.vendra.test'],
]);

it('keeps proxied central panel assets on https via X-Forwarded-Proto', function (string $origin): void {
    // Simulate the proxy forwarding plain HTTP with `X-Forwarded-Proto: https`.
    $httpUrl = str_replace('https://', 'http://', $origin).'/login';

    $this->get($httpUrl, ['X-Forwarded-Proto' => 'https'])
        ->assertSuccessful()
        ->assertSee($origin.'/images/vendra-logo.svg', escape: false)
        ->assertSee('src="'.$origin.'/livewire-', escape: false)
        ->assertDontSee(str_replace('https://', 'http://', $origin).'/livewire-', escape: false);
})->with([
    'console' => 'https://console.vendra.test',
    'reseller' => 'https://reseller.vendra.test',
]);

it('serves tenant login assets over the external HTTPS origin on the first proxied request', function (): void {
    Store::factory()->active()->create(['slug' => 'acme']);

    $host = 'acme.admin.vendra.test';
    $origin = 'https://'.$host.':8443';
    $request = Request::create('http://'.$host.':8080/login', server: [
        'REMOTE_ADDR' => '10.0.0.2',
        'HTTP_X_FORWARDED_HOST' => $host,
        'HTTP_X_FORWARDED_PROTO' => 'https',
        'HTTP_X_FORWARDED_PORT' => '8443',
        'HTTP_ORIGIN' => 'https://unrelated.example.test',
    ]);
    $testApp = app();
    $pdo = $testApp['db']->connection()->getPdo();
    $switchTasks = config()->array('multitenancy.switch_tenant_tasks');
    $environment = Env::getRepository();
    $originalConsoleMode = $environment->get('APP_RUNNING_IN_CONSOLE');
    $trustedProxies = Request::getTrustedProxies();
    $trustedHeaders = Request::getTrustedHeaderSet();
    Request::setTrustedProxies([], $trustedHeaders);
    $environment->set('APP_RUNNING_IN_CONSOLE', 'false');

    try {
        // The test client normally boots in console mode, where Spatie skips its request tenant lookup.
        $httpApp = require base_path('bootstrap/app.php');
        $httpApp->afterBootstrapping(RegisterProviders::class, function (Application $app) use ($pdo, $switchTasks): void {
            $app['db']->connection()->setPdo($pdo);
            $app['config']->set('multitenancy.switch_tenant_tasks', $switchTasks);
        });

        $response = $httpApp->make(Kernel::class)->handle($request);
    } finally {
        if ($originalConsoleMode === null) {
            $environment->clear('APP_RUNNING_IN_CONSOLE');
        } else {
            $environment->set('APP_RUNNING_IN_CONSOLE', $originalConsoleMode);
        }

        Application::setInstance($testApp);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($testApp);
        Request::setTrustedProxies($trustedProxies, $trustedHeaders);
    }

    TestResponse::fromBaseResponse($response, $request)
        ->assertOk()
        ->assertSee('href="'.$origin.'/fonts/filament/filament/inter/index.css', escape: false)
        ->assertSee('href="'.$origin.'/build/assets/theme-', escape: false)
        ->assertSee('src="'.$origin.'/js/filament/filament/app.js', escape: false)
        ->assertSee('src="'.$origin.'/livewire-', escape: false)
        ->assertDontSee('http://'.$host, escape: false)
        ->assertHeaderMissing('Access-Control-Allow-Origin');
});

it('isolates panel sessions while sharing the canonical user', function (): void {
    expect(config('auth.guards.web.provider'))->toBe('users')
        ->and(config('auth.guards.console.provider'))->toBe('console')
        ->and(config('auth.guards.reseller.provider'))->toBe('reseller')
        ->and(config('auth.providers.users.model'))->toBe(User::class)
        ->and(config('auth.providers.console.model'))->toBe(User::class)
        ->and(config('auth.providers.reseller.model'))->toBe(User::class)
        ->and(config('auth.passwords.users.provider'))->toBe('users')
        ->and(config('auth.passwords.console.provider'))->toBe('console')
        ->and(config('auth.passwords.reseller.provider'))->toBe('reseller')
        ->and(config('auth.passwords.users.table'))->toBe('password_reset_tokens')
        ->and(config('auth.passwords.console.table'))->toBe('console_password_reset_tokens')
        ->and(config('auth.passwords.reseller.table'))->toBe('reseller_password_reset_tokens');
});

it('uses the full content width for localized navigation and pages', function (): void {
    $panel = new AdminPanelServiceProvider(app())->panel(Panel::make());

    expect($panel->getMaxContentWidth())->toBe(Width::Full);
});

it('uses the Vendra logo in light and dark modes', function (): void {
    $panel = new AdminPanelServiceProvider(app())->panel(Panel::make());

    expect($panel->getBrandName())->toBe('Vendra')
        ->and($panel->getBrandLogo())->toBe(asset('images/vendra-logo.svg'))
        ->and($panel->getDarkModeBrandLogo())->toBe(asset('images/vendra-logo-dark.svg'))
        ->and($panel->getBrandLogoHeight())->toBe('2rem')
        ->and(public_path('images/vendra-logo.svg'))->toBeFile()
        ->and(public_path('images/vendra-logo-dark.svg'))->toBeFile();
});

it('uses the font matching the application locale', function (string $locale, string $font): void {
    app()->setLocale($locale);

    $panel = new AdminPanelServiceProvider(app())->panel(Panel::make());

    expect($panel->getFontFamily())->toBe($font);
})->with([
    'Persian' => ['fa', 'Vazirmatn'],
    'English' => ['en', 'Google'],
    'German' => ['de', 'Google'],
]);

it('uses the Vendra Language catalog for translatable resources', function (): void {
    config()->set('vendra-language.locales', ['EN', 'pt_br']);

    $panel = new AdminPanelServiceProvider(app())->panel(Panel::make());
    $plugin = $panel->getPlugin('spatie-translatable');

    expect($plugin)->toBeInstanceOf(SpatieTranslatablePlugin::class)
        ->and($plugin->getDefaultLocales())->toBe(['en', 'pt-BR']);
});

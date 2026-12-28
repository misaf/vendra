<?php

declare(strict_types=1);

use App\Filament\Admin\Pages\ManageStorefrontSettings;
use App\Settings\GeneralSettings;
use Filament\Facades\Filament;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Misaf\DockerEngine\Transport\Request;
use Misaf\VendraCurrency\Actions\SetDefaultCurrencyAction;
use Misaf\VendraCurrency\Database\Factories\CurrencyFactory;
use Misaf\VendraLanguage\Models\Language;
use Misaf\VendraPermission\Actions\CreateRoleAction;
use Misaf\VendraStore\Actions\RequestStorefrontDeploymentAction;
use Misaf\VendraStore\Actions\UpdateStorefrontConfigurationAction;
use Misaf\VendraStore\Enums\StorefrontDeploymentStatus;
use Misaf\VendraStore\Enums\StorefrontDesiredState;
use Misaf\VendraStore\Jobs\ProvisionStorefrontJob;
use Misaf\VendraStore\Models\Store;
use Misaf\VendraStore\Models\StorefrontDeployment;
use Misaf\VendraStore\Support\StorefrontConfigurationMap;
use Misaf\VendraStore\Support\StorefrontContainerDefinitionFactory;
use Misaf\VendraStore\Support\StorefrontProvisionRequest;
use Misaf\VendraUser\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

function actAsStoreAdministrator(Store $store): void
{
    $store->makeCurrent();
    $role = resolve(CreateRoleAction::class)->execute($store, Config::string('vendra-permission.admin_role'), guardName: 'web');
    $user = User::factory()->forTenant($store)->create();
    $user->assignRole($role);
    actingAs($user, 'web');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
}

it('saves trust seals for a store without a managed storefront deployment', function (): void {
    $store = Store::factory()->active()->create();
    actAsStoreAdministrator($store);
    Queue::fake();
    $seal = [
        'kind' => 'enamad',
        'verificationUrl' => 'https://provider.example.com/verify?id=8&signature=A%2BB',
        'imageUrl' => 'https://provider.example.com/seal.svg?id=8',
    ];

    livewire(ManageStorefrontSettings::class)
        ->fillForm(['trustSeals' => [$seal]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(resolve(GeneralSettings::class)->trustSeals)->toBe([$seal]);
    Queue::assertNothingPushed();
});

it('rejects a seal URL with an unsupported scheme', function (): void {
    actAsStoreAdministrator(Store::factory()->active()->create());

    livewire(ManageStorefrontSettings::class)
        ->fillForm(['trustSeals' => [[
            'kind' => 'enamad',
            'verificationUrl' => 'javascript:example',
            'imageUrl' => 'https://provider.example.com/seal.svg',
        ]]])
        ->call('save')
        ->assertHasFormErrors();

    expect(resolve(GeneralSettings::class)->trustSeals)->toBeEmpty();
});

it('lets the store administrator replace sample details and request a redeployment', function (): void {
    Config::set('container.drivers.docker.host', 'http://provisioner:8080');
    Config::set('vendra-store.storefront.network', 'traefik-public');
    $runtime = fakeDockerEngine();
    $store = Store::factory()->active()->create(['name' => 'Sample Flowers']);
    $form = storefrontRequestData();
    Queue::fake();
    $deployment = resolve(RequestStorefrontDeploymentAction::class)->execute(
        $store,
        'acme.test',
        Arr::only($form, ['storefront_image_id', 'storefront_slug']),
    );
    expect(Arr::get($deployment->configuration, 'contact.mobilePhone'))->toBe('00000000000');
    Queue::assertPushed(ProvisionStorefrontJob::class, fn (ProvisionStorefrontJob $job): bool => $job->deploymentId === $deployment->id && ! $job->force);
    app()->call([Queue::pushed(ProvisionStorefrontJob::class)->sole(), 'handle']);
    Queue::fake();
    actAsStoreAdministrator($store);

    livewire(ManageStorefrontSettings::class)
        ->assertFormFieldExists('storefront_mobile_phone')
        ->assertFormFieldDoesNotExist('storefront_slug')
        ->fillForm([
            ...Arr::only($form, StorefrontConfigurationMap::EDITABLE_FIELDS),
            'name' => 'Rose Garden',
            'storefront_locality' => 'Shiraz',
            'storefront_map_query' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(Arr::get($deployment->fresh()->configuration, 'contact.mobilePhone'))->toBe('09120000000')
        ->and(Arr::get($deployment->fresh()->configuration, 'address.locality'))->toBe('Shiraz')
        ->and($deployment->fresh()->slug)->toBe('acme-flowers');
    Queue::assertPushed(ProvisionStorefrontJob::class, fn (ProvisionStorefrontJob $job): bool => $job->deploymentId === $deployment->id && $job->force);
    app()->call([Queue::pushed(ProvisionStorefrontJob::class)->sole(), 'handle']);

    $profiles = collect($runtime->requests)
        ->filter(fn (Request $request): bool => str_ends_with($request->path, '/containers/create'))
        ->flatMap(fn (Request $request): array => Arr::array($request->body, 'Env'))
        ->filter(fn (string $entry): bool => str_starts_with($entry, 'VF_STOREFRONT_PROFILE='))
        ->map(fn (string $entry): array => json_decode(Str::after($entry, '='), true, flags: JSON_THROW_ON_ERROR))
        ->values();

    expect($profiles)->toHaveCount(2)
        ->and(Arr::get($profiles->first(), 'name.en'))->toBe('Sample Flowers')
        ->and(Arr::get($profiles->first(), 'contact.mapQuery'))->toBe('35.7,51.4')
        ->and(Arr::get($profiles->last(), 'name.en'))->toBe('Rose Garden')
        ->and(Arr::get($profiles->last(), 'contact.mobilePhone'))->toBe('09120000000')
        ->and(Arr::get($profiles->last(), 'address.locality'))->toBe('Shiraz')
        ->and(Arr::get($profiles->last(), 'contact.mapQuery'))->toBe('');
});

it('lets the store administrator update contact details without changing another store', function (): void {
    Config::set('container.drivers.docker.host', 'http://provisioner:8080');
    $store = Store::factory()->active()->create();
    $form = storefrontRequestData();
    $deployment = StorefrontDeployment::factory()->for($store)->create([
        'configuration' => StorefrontConfigurationMap::toConfiguration($form),
    ]);
    $otherStore = Store::factory()->active()->create();
    $otherDeployment = StorefrontDeployment::factory()->for($otherStore)->create([
        'configuration' => StorefrontConfigurationMap::toConfiguration($form),
    ]);
    actAsStoreAdministrator($store);
    Queue::fake();

    livewire(ManageStorefrontSettings::class)
        ->assertFormSet(['storefront_office_phone' => '02100000000'])
        ->assertFormSet(['name' => 'Acme Flowers'])
        ->fillForm(['storefront_office_phone' => '02199999999', 'name' => 'Rose Garden', 'description' => 'Fresh flowers daily.'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Arr::get($deployment->fresh()->configuration, 'contact.officePhone'))->toBe('02199999999')
        ->and(Arr::get($deployment->fresh()->configuration, 'name'))->toBe(['en' => 'Rose Garden', 'fa' => 'گل‌فروشی اکمی'])
        ->and(resolve(GeneralSettings::class)->name)->toBe(['en' => 'Rose Garden'])
        ->and(resolve(GeneralSettings::class)->description)->toBe(['en' => 'Fresh flowers daily.'])
        ->and(Arr::get($otherDeployment->fresh()->configuration, 'contact.officePhone'))->toBe('02100000000')
        ->and(Arr::get($otherDeployment->fresh()->configuration, 'name.en'))->toBe('Acme Flowers');
    Queue::assertPushed(ProvisionStorefrontJob::class, fn (ProvisionStorefrontJob $job): bool => $job->deploymentId === $deployment->id && $job->force);
});

it('saves cleared public details and requests a redeployment', function (): void {
    Config::set('container.drivers.docker.host', 'http://provisioner:8080');
    $store = Store::factory()->active()->create();
    $form = storefrontRequestData();
    $deployment = StorefrontDeployment::factory()->for($store)->create([
        'configuration' => StorefrontConfigurationMap::toConfiguration($form),
    ]);
    actAsStoreAdministrator($store);
    Queue::fake();

    livewire(ManageStorefrontSettings::class)
        ->fillForm(['storefront_mobile_phone' => '', 'storefront_contact_email' => '', 'storefront_map_query' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    $configuration = $deployment->fresh()->configuration;
    expect(Arr::get($configuration, 'contact.mobilePhone'))->toBe('')
        ->and(Arr::get($configuration, 'contact.email'))->toBe('')
        ->and(Arr::get($configuration, 'contact.mapQuery'))->toBe('');
    Queue::assertPushed(ProvisionStorefrontJob::class, fn (ProvisionStorefrontJob $job): bool => $job->deploymentId === $deployment->id && $job->force);
});

it('publishes the store default currency instead of asking for one', function (): void {
    $store = Store::factory()->active()->create();
    actAsStoreAdministrator($store);
    CurrencyFactory::new()->active()->code('EUR')->default()->createOne(['position' => 1]);
    $deployment = StorefrontDeployment::factory()->for($store)->create([
        'configuration' => StorefrontConfigurationMap::toConfiguration(storefrontRequestData()),
    ]);
    Queue::fake();

    livewire(ManageStorefrontSettings::class)
        ->assertFormFieldDoesNotExist('storefront_price_currency')
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Arr::get($deployment->fresh()->configuration, 'priceCurrency'))->toBe('EUR');

    resolve(SetDefaultCurrencyAction::class)->execute(CurrencyFactory::new()->active()->code('USD')->createOne(['position' => 2]));

    expect(Arr::get($deployment->fresh()->configuration, 'priceCurrency'))->toBe('USD');
});

it('lets a store without a managed storefront name itself and the admin panel', function (): void {
    $store = Store::factory()->active()->create(['name' => 'Local Flowers']);
    actAsStoreAdministrator($store);

    livewire(ManageStorefrontSettings::class)
        ->assertFormSet(['name' => 'Local Flowers'])
        ->assertFormFieldDoesNotExist('storefront_mobile_phone')
        ->fillForm(['name' => 'Rose Garden'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(resolve(GeneralSettings::class)->name)->toBe(['en' => 'Rose Garden'])
        ->and(Filament::getPanel('admin')->getBrandName())->toBe('Rose Garden')
        ->and($store->storefrontDeployment()->exists())->toBeFalse();
});

it('switches the name and description by installed language', function (): void {
    $store = Store::factory()->active()->create(['name' => 'Local Flowers']);
    actAsStoreAdministrator($store);
    Language::factory()->active()->create(['locale' => 'en']);
    Language::factory()->active()->create(['locale' => 'fa']);

    livewire(ManageStorefrontSettings::class)
        ->set('activeLocale', 'en')
        ->fillForm(['name' => 'Rose Garden', 'description' => 'Fresh flowers daily.'])
        ->set('activeLocale', 'fa')
        ->assertFormSet(['name' => 'Local Flowers', 'description' => null])
        ->fillForm(['name' => 'گل رز'])
        ->set('activeLocale', 'en')
        ->assertFormSet(['name' => 'Rose Garden', 'description' => 'Fresh flowers daily.'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(resolve(GeneralSettings::class)->name)->toBe(['en' => 'Rose Garden', 'fa' => 'گل رز'])
        ->and(resolve(GeneralSettings::class)->description)->toBe(['en' => 'Fresh flowers daily.']);
});

it('requires a name for every installed language', function (): void {
    actAsStoreAdministrator(Store::factory()->active()->create());
    Language::factory()->active()->create(['locale' => 'en']);
    Language::factory()->active()->create(['locale' => 'fa']);

    livewire(ManageStorefrontSettings::class)
        ->fillForm(['name' => ''])
        ->call('save')
        ->assertHasFormErrors(['name' => 'required']);

    livewire(ManageStorefrontSettings::class)
        ->set('activeLocale', 'fa')
        ->fillForm(['name' => ''])
        ->set('activeLocale', 'en')
        ->call('save')
        ->assertSet('activeLocale', 'fa')
        ->assertHasFormErrors(['name']);

    expect(resolve(GeneralSettings::class)->name)->toBeEmpty();
});

it('publishes the selected language independently for each new storefront', function (string $locale, array $enabled, bool $multilingual): void {
    Queue::fake();
    $store = Store::factory()->active()->create();
    $other = Store::factory()->active()->create();
    $form = [
        ...storefrontRequestData(),
        'storefront_default_locale' => $locale,
        'storefront_enabled_locales' => $enabled,
        'storefront_multilingual' => $multilingual,
    ];
    $deployment = resolve(RequestStorefrontDeploymentAction::class)->execute($store, 'acme.test', $form);
    $policy = ['defaultLocale' => $locale, 'enabledLocales' => $enabled, 'multilingual' => $multilingual];

    expect($deployment->configuration['localization'])->toBe($policy)
        ->and($store->execute(fn () => Language::query()->active()->pluck('locale')->all()))->toEqualCanonicalizing($enabled)
        ->and($other->execute(fn () => Language::query()->count()))->toBe(0);
    $request = StorefrontProvisionRequest::for($deployment);
    expect(array_keys($request->publicProfile()['name']))->toEqualCanonicalizing($enabled);
    $container = resolve(StorefrontContainerDefinitionFactory::class)->build($request);
    expect($container->environment['VF_TENANT_LOCALE_SETTINGS'] ?? null)->not->toBeNull()
        ->and(json_decode($container->environment['VF_TENANT_LOCALE_SETTINGS'], true, flags: JSON_THROW_ON_ERROR))->toBe(['default' => $policy]);
})->with([
    ['en', ['en'], false],
    ['fa', ['fa'], false],
    ['fa', ['en', 'fa'], true],
]);

it('changes storefront participation while retaining translations and tenant isolation', function (): void {
    Config::set('container.drivers.docker.host', 'http://provisioner:8080');
    Queue::fake();
    $store = Store::factory()->active()->create();
    $deployment = resolve(RequestStorefrontDeploymentAction::class)->execute($store, 'acme.test', [
        ...storefrontRequestData(),
        'storefront_default_locale' => 'en',
        'storefront_enabled_locales' => ['en', 'fa'],
        'storefront_multilingual' => true,
        'storefront_ordering_enabled' => true,
        'storefront_order_history_enabled' => false,
        'storefront_wishlist_enabled' => true,
    ]);
    $other = StorefrontDeployment::factory()->create();
    $otherConfiguration = $other->configuration;
    actAsStoreAdministrator($store);
    Queue::fake();

    livewire(ManageStorefrontSettings::class)
        ->fillForm(['storefront_default_locale' => 'fa', 'storefront_multilingual' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    $configuration = $deployment->fresh()->configuration;
    expect($configuration['localization'])->toBe(['defaultLocale' => 'fa', 'enabledLocales' => ['fa'], 'multilingual' => false])
        ->and($configuration['name']['en'])->toBe('Acme Flowers')
        ->and($configuration['name']['fa'])->toBe('گل‌فروشی اکمی')
        ->and($configuration)->toMatchArray(['orderingEnabled' => true, 'orderHistoryEnabled' => false, 'wishlistEnabled' => true])
        ->and($other->fresh()->configuration)->toBe($otherConfiguration);
    Queue::assertPushed(ProvisionStorefrontJob::class, fn (ProvisionStorefrontJob $job): bool => $job->deploymentId === $deployment->id && $job->force);
});

it('publishes consecutive locale changes through the central storefront worker', function (): void {
    Config::set('cache.default', 'database');
    app()->forgetInstance('cache.store');
    Config::set('queue.default', 'database');
    Config::set('container.drivers.docker.host', 'http://provisioner:8080');
    $runtime = fakeDockerEngine();
    $store = Store::factory()->active()->create();
    $deployment = StorefrontDeployment::factory()->for($store)->create(['status' => StorefrontDeploymentStatus::Ready]);
    $other = StorefrontDeployment::factory()->create();
    $otherConfiguration = $other->configuration;
    $store->makeCurrent();
    Language::factory()->active()->create(['locale' => 'en']);
    Language::factory()->active()->create(['locale' => 'fa']);
    $queue = Queue::connection('database');
    $action = resolve(UpdateStorefrontConfigurationAction::class);

    foreach ([
        ['defaultLocale' => 'en', 'enabledLocales' => ['en'], 'multilingual' => false],
        ['defaultLocale' => 'fa', 'enabledLocales' => ['fa'], 'multilingual' => false],
        ['defaultLocale' => 'en', 'enabledLocales' => ['en', 'fa'], 'multilingual' => true],
    ] as $policy) {
        $action->execute($deployment, [
            'storefront_default_locale' => $policy['defaultLocale'],
            'storefront_enabled_locales' => $policy['enabledLocales'],
            'storefront_multilingual' => $policy['multilingual'],
        ]);

        expect(Store::current()?->id)->toBe($store->id)
            ->and($queue->size(ProvisionStorefrontJob::QUEUE))->toBe(1);

        Store::forgetCurrent();
        ProvisionStorefrontJob::dispatchAfterCommit($deployment->id, force: true);
        expect($queue->size(ProvisionStorefrontJob::QUEUE))->toBe(1);
        $job = $queue->pop(ProvisionStorefrontJob::QUEUE);
        expect($job)->not->toBeNull();
        $job->fire();

        $environment = collect($runtime->requests)
            ->filter(fn (Request $request): bool => str_ends_with($request->path, '/containers/create'))
            ->last()?->body['Env'] ?? [];
        expect($environment)->toContain('VF_TENANT_LOCALE_SETTINGS='.json_encode(['default' => $policy], JSON_THROW_ON_ERROR))
            ->and($deployment->refresh()->status)->toBe(StorefrontDeploymentStatus::Ready)
            ->and($queue->size(ProvisionStorefrontJob::QUEUE))->toBe(0)
            ->and($other->refresh()->configuration)->toBe($otherConfiguration);

        $store->makeCurrent();
    }
});

it('does not queue locale work before commit or after a rollback, unchanged save or stopped deployment', function (): void {
    Config::set('cache.default', 'database');
    app()->forgetInstance('cache.store');
    Config::set('queue.default', 'database');
    Config::set('container.drivers.docker.host', 'http://provisioner:8080');
    $store = Store::factory()->active()->create();
    $policy = ['defaultLocale' => 'en', 'enabledLocales' => ['en'], 'multilingual' => false];
    $deployment = StorefrontDeployment::factory()->for($store)->create(['status' => StorefrontDeploymentStatus::Ready]);
    $deployment->update(['configuration' => [...$deployment->configuration, 'localization' => $policy]]);
    $store->makeCurrent();
    Language::factory()->active()->create(['locale' => 'en']);
    Language::factory()->active()->create(['locale' => 'fa']);
    $queue = Queue::connection('database');
    $action = resolve(UpdateStorefrontConfigurationAction::class);

    DB::beginTransaction();
    $action->execute($deployment, ['storefront_default_locale' => 'fa']);
    expect($queue->size(ProvisionStorefrontJob::QUEUE))->toBe(0);
    DB::rollBack();

    expect($deployment->refresh()->configuration['localization'])->toBe($policy)
        ->and($queue->size(ProvisionStorefrontJob::QUEUE))->toBe(0);

    $action->execute($deployment, ['storefront_default_locale' => 'en']);
    expect($queue->size(ProvisionStorefrontJob::QUEUE))->toBe(0);

    $deployment->markDesiredState(StorefrontDesiredState::Stopped);
    $action->execute($deployment, ['storefront_default_locale' => 'fa']);
    expect($queue->size(ProvisionStorefrontJob::QUEUE))->toBe(0)
        ->and($deployment->refresh()->configuration['localization']['defaultLocale'])->toBe('fa');

    $deployment->markDesiredState(StorefrontDesiredState::Running);
    $action->execute($deployment, ['storefront_default_locale' => 'en']);
    expect($queue->size(ProvisionStorefrontJob::QUEUE))->toBe(1);
});

it('rejects invalid locale policy changes before modifying a deployment', function (array $form): void {
    Queue::fake();
    $store = Store::factory()->active()->create();
    $deployment = resolve(RequestStorefrontDeploymentAction::class)->execute($store, 'acme.test', storefrontRequestData());
    $configuration = $deployment->configuration;
    Queue::fake();

    expect(fn () => resolve(UpdateStorefrontConfigurationAction::class)->execute($deployment, $form))
        ->toThrow(ValidationException::class)
        ->and($deployment->fresh()->configuration)->toBe($configuration);
    Queue::assertNothingPushed();
})->with([
    [['storefront_default_locale' => 'fa']],
    [['storefront_default_locale' => 'de']],
    [['storefront_default_locale' => 'en', 'storefront_enabled_locales' => [], 'storefront_multilingual' => true]],
    [['storefront_default_locale' => 'en', 'storefront_enabled_locales' => ['en', 'en'], 'storefront_multilingual' => true]],
    [['storefront_default_locale' => 'fa', 'storefront_enabled_locales' => ['en'], 'storefront_multilingual' => false]],
    [['storefront_default_locale' => 'en', 'storefront_enabled_locales' => ['en', 'fa'], 'storefront_multilingual' => false]],
]);

it('preserves the legacy locale contract until the merchant explicitly selects a policy', function (): void {
    Queue::fake();
    $store = Store::factory()->active()->create();
    $deployment = StorefrontDeployment::factory()->for($store)->create([
        'configuration' => StorefrontConfigurationMap::toConfiguration(storefrontRequestData()),
    ]);
    $before = $deployment->configuration;
    actAsStoreAdministrator($store);

    livewire(ManageStorefrontSettings::class)
        ->fillForm(['storefront_office_phone' => '+989121112233'])
        ->call('save')
        ->assertHasNoFormErrors();

    $deployment->refresh();
    expect($deployment->configuration)->not->toHaveKey('localization')
        ->and($deployment->configuration['name'])->toBe($before['name']);
    $definition = resolve(StorefrontContainerDefinitionFactory::class)->build(StorefrontProvisionRequest::for($deployment));
    expect($definition->environment)->not->toHaveKey('VF_TENANT_LOCALE_SETTINGS');
});

it('prevents disabling or deleting a participating language and logs policy changes for the owning store', function (): void {
    Queue::fake();
    $store = Store::factory()->active()->create();
    actAsStoreAdministrator($store);
    Config::set('activitylog.enabled', true);
    $deployment = resolve(RequestStorefrontDeploymentAction::class)->execute($store, 'acme.test', [
        ...storefrontRequestData(),
        'storefront_default_locale' => 'en',
        'storefront_enabled_locales' => ['en', 'fa'],
        'storefront_multilingual' => true,
    ]);
    $persian = Language::query()->where('locale', 'fa')->firstOrFail();

    expect(fn () => $persian->update(['active' => false]))->toThrow(ValidationException::class)
        ->and(fn () => $persian->fresh()->delete())->toThrow(ValidationException::class)
        ->and($persian->fresh()->active)->toBeTrue();

    resolve(UpdateStorefrontConfigurationAction::class)->execute($deployment, ['storefront_default_locale' => 'en']);
    $persian->refresh()->update(['active' => false]);
    expect($persian->fresh()->active)->toBeFalse();

    $activity = DB::table('activity_log')->where('event', 'storefront-localization')->orderByDesc('id')->first();
    expect($activity->tenant_id)->toBe($store->id)
        ->and($activity->causer_id)->toBe(auth()->id())
        ->and(json_decode($activity->properties, true, flags: JSON_THROW_ON_ERROR)['new'])->toBe([
            'defaultLocale' => 'en', 'enabledLocales' => ['en'], 'multilingual' => false,
        ]);
});

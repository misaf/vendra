<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Misaf\VendraStore\Actions\RedeployStoreStorefrontAction;
use Misaf\VendraStore\Actions\UpdateStorefrontConfigurationAction;
use Misaf\VendraStore\Contracts\StorefrontLanguageInventory;
use Misaf\VendraStore\Enums\StorefrontDeploymentStatus;
use Misaf\VendraStore\Jobs\ProvisionStorefrontJob;
use Misaf\VendraStore\Models\Store;
use Misaf\VendraStore\Models\StorefrontDeployment;
use Misaf\VendraStore\Models\StorefrontImage;
use Misaf\VendraStore\Support\StorefrontConfigurationMap;
use Symfony\Component\Process\Process;

it('serves the live catalog over private TLS and applies saved profile and Journal settings on redeploy', function (): void {
    $image = getenv('STOREFRONT_TEST_IMAGE');
    if ($image === false || $image === '') {
        $this->markTestSkipped('Set STOREFRONT_TEST_IMAGE to a locally available Design System image.');
    }

    $host = getenv('STOREFRONT_TEST_DOCKER_HOST') ?: 'unix:///var/run/docker.sock';
    $network = 'vendra-catalog-test-'.Str::lower(Str::random(10));
    $backend = $network.'-api';
    $storefront = $network.'-storefront';
    $disabledStorefront = $network.'-disabled';
    $directory = sys_get_temp_dir().'/'.$network;
    $docker = static fn (string ...$arguments): Process => new Process(['docker', '--host', $host, ...$arguments], timeout: 60);
    $containerId = static fn (): string => trim($docker('inspect', '--format', '{{.Id}}', $storefront)->mustRun()->getOutput());
    $read = static fn (string $container, string $path, int $status = 200): string => $docker(
        'exec', $container, 'node', '-e', <<<'JS'
        const [path, status] = process.argv.slice(1);
        fetch('http://127.0.0.1:3000' + path)
            .then(async response => {
                if (response.status !== Number(status)) {
                    throw new Error(path + ' returned HTTP ' + response.status + ', expected ' + status);
                }
                console.log(await response.text());
            })
            .catch(error => { console.error(error); process.exitCode = 1; });
        JS, $path, (string) $status,
    )->mustRun()->getOutput();
    $shop = static fn (): string => $read($storefront, '/en/shop/');
    $journal = static function () use ($read, $storefront): void {
        expect($read($storefront, '/en/journal/'))->toContain('Notes from the private garden', '/en/journal/garden-notes/')
            ->and($read($storefront, '/fa/journal/'))->toContain('یادداشت‌های باغ خصوصی')
            ->and($read($storefront, '/en/journal/garden-notes/'))->toContain('Fresh notes from the private API.')
            ->and($read($storefront, '/fa/journal/'.rawurlencode('یادداشت‌های-باغ').'/'))->toContain('یادداشت‌های تازه از باغ.');
    };

    $deployment = StorefrontDeployment::factory()
        ->for(Store::factory()->active())
        ->for(StorefrontImage::factory()->state(['image' => $image]), 'storefrontImage')
        ->create([
            'slug' => 'storefront',
            'domain' => 'storefront.test',
            'configuration' => StorefrontConfigurationMap::toConfiguration([
                ...StorefrontConfigurationMap::sampleForm('Rose Garden', 'contact@storefront.test'),
                'storefront_office_phone' => '+987132221100',
                'storefront_locality' => 'Shiraz',
                'storefront_journal_enabled' => true,
                'storefront_ordering_enabled' => true,
                'storefront_order_history_enabled' => true,
                'storefront_wishlist_enabled' => true,
            ]),
        ]);

    $disabledDeployment = StorefrontDeployment::factory()
        ->for(Store::factory()->active())
        ->for($deployment->storefrontImage()->firstOrFail(), 'storefrontImage')
        ->create([
            'slug' => 'disabled',
            'domain' => 'disabled.storefront.test',
            'configuration' => StorefrontConfigurationMap::toConfiguration(
                StorefrontConfigurationMap::sampleForm('Other Garden', 'contact@disabled.storefront.test'),
            ),
        ]);

    Config::set([
        'container.drivers.docker.host' => $host,
        'container.drivers.docker.api_version' => null,
        'vendra-store.storefront.network' => $network,
        'vendra-store.storefront.name_prefix' => $network.'-',
        'vendra-store.storefront.pull' => false,
        'vendra-store.storefront.port' => 3000,
        'vendra-store.storefront.health_path' => '/api/health',
        'vendra-store.storefront.health_timeout' => 45,
        'vendra-store.storefront.api_url' => 'https://catalog.test:3443/store/api/',
        'vendra-store.storefront.managed_bff_store_ids' => (string) $deployment->store_id,
        'vendra-store.storefront.certificates_path' => $directory,
        'vendra-store.storefront.ca_file' => '/certs/catalog.pem',
    ]);

    File::makeDirectory($directory, 0755);

    try {
        new Process([
            'openssl', 'req', '-x509', '-newkey', 'rsa:2048', '-noenc', '-days', '1',
            '-subj', '/CN=catalog.test', '-addext', 'subjectAltName=DNS:catalog.test',
            '-keyout', $directory.'/catalog-key.pem', '-out', $directory.'/catalog.pem',
        ])->mustRun();
        File::copy(__DIR__.'/../Fixtures/storefront-catalog.cjs', $directory.'/server.cjs');
        $docker('network', 'create', $network)->mustRun();
        $docker(
            'run', '--detach', '--rm', '--name', $backend, '--network', $network,
            '--network-alias', 'catalog.test', '--user', '0:0',
            '--mount', 'type=bind,source='.$directory.',target=/fixture,readonly',
            $image, 'node', '/fixture/server.cjs',
        )->mustRun();

        app()->call([new ProvisionStorefrontJob($deployment->id), 'handle']);

        expect($deployment->refresh()->status)->toBe(StorefrontDeploymentStatus::Ready);
        $originalContainer = $containerId();
        $read($storefront, '/api/customer-ordering/?action=bag', 401);
        $read($storefront, '/api/customer-orders/', 401);
        $read($storefront, '/api/customer-wishlist/', 401);
        $journal();
        expect($shop())->toContain(
            'Private API garden roses',
            '/en/product/LIVE-ROSES/',
            'Rose Garden',
            'Shiraz, Iran',
            'tel:+987132221100',
            'mailto:contact@storefront.test',
        );

        resolve(UpdateStorefrontConfigurationAction::class)->execute($deployment, [
            'storefront_name' => ['en' => 'Rose House'],
            'storefront_office_phone' => '+987133330000',
            'storefront_contact_email' => '',
            'storefront_locality' => 'Tabriz',
        ]);

        expect($deployment->refresh()->status)->toBe(StorefrontDeploymentStatus::Ready)
            ->and($containerId())->not->toBe($originalContainer)
            ->and($shop())->toContain('/en/product/LIVE-ROSES/', 'Rose House', 'Tabriz, Iran', 'tel:+987133330000')->not->toContain('Rose Garden', 'tel:+987132221100', 'mailto:contact@storefront.test');

        $journal();
        $previousContainer = $containerId();

        resolve(RedeployStoreStorefrontAction::class)->execute($deployment);
        expect($containerId())->not->toBe($previousContainer);
        $journal();

        app()->call([new ProvisionStorefrontJob($disabledDeployment->id), 'handle']);
        $read($disabledStorefront, '/en/journal/', 404);
        $read($disabledStorefront, '/api/customer-ordering/?action=bag', 404);
        $read($disabledStorefront, '/api/customer-orders/', 404);
        $read($disabledStorefront, '/api/customer-wishlist/', 404);
        expect($read($disabledStorefront, '/en/shop/'))->toContain('Private API garden roses');

        resolve(RedeployStoreStorefrontAction::class)->execute($deployment, journalEnabled: false, commerceForm: [
            'storefront_ordering_enabled' => false,
        ]);
        $read($storefront, '/api/customer-ordering/?action=bag', 404);
        $read($storefront, '/api/customer-orders/', 401);
        $read($storefront, '/api/customer-wishlist/', 401);
        $read($storefront, '/en/journal/', 404);
        $read($storefront, '/fa/journal/'.rawurlencode('یادداشت‌های-باغ').'/', 404);
        expect($shop())->toContain('Private API garden roses');

        resolve(StorefrontLanguageInventory::class)->initialize($deployment->store()->firstOrFail(), ['en', 'fa']);
        resolve(UpdateStorefrontConfigurationAction::class)->execute($deployment, [
            'storefront_default_locale' => 'fa',
            'storefront_name' => ['fa' => 'باغ رز'],
        ]);
        expect($read($storefront, '/fa/shop/'))->toContain('lang="fa"', 'dir="rtl"', 'باغ رز')
            ->and($shop())->toContain('lang="fa"', 'dir="rtl"')
            ->and($read($disabledStorefront, '/en/shop/'))->toContain('lang="en"', 'dir="ltr"');

        resolve(UpdateStorefrontConfigurationAction::class)->execute($deployment, [
            'storefront_default_locale' => 'en',
            'storefront_multilingual' => true,
            'storefront_enabled_locales' => ['en', 'fa'],
        ]);
        expect($shop())->toContain('lang="en"', 'dir="ltr"', 'Rose House')
            ->and($read($storefront, '/fa/shop/'))->toContain('lang="fa"', 'dir="rtl"', 'باغ رز');

        $docker('exec', $backend, 'touch', '/tmp/catalog-empty')->mustRun();

        expect($shop())->toContain('No products are available in this selection.')->not->toContain('/en/product/LIVE-ROSES/');
    } finally {
        $docker('rm', '--force', $storefront, $disabledStorefront, $backend)->run();
        $docker('network', 'rm', $network)->run();
        File::deleteDirectory($directory);
    }
});

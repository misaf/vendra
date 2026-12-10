<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Misaf\VendraStore\Actions\RedeployStoreStorefrontAction;
use Misaf\VendraStore\Enums\StorefrontDeploymentStatus;
use Misaf\VendraStore\Jobs\ProvisionStorefrontJob;
use Misaf\VendraStore\Models\Store;
use Misaf\VendraStore\Models\StorefrontDeployment;
use Misaf\VendraStore\Models\StorefrontImage;
use Symfony\Component\Process\Process;

it('renders the live catalog over private TLS and stays live with an empty catalog after redeploy', function (): void {
    $image = getenv('STOREFRONT_TEST_IMAGE');
    if ($image === false || $image === '') {
        $this->markTestSkipped('Set STOREFRONT_TEST_IMAGE to a locally available Design System image.');
    }

    $host = getenv('STOREFRONT_TEST_DOCKER_HOST') ?: 'unix:///var/run/docker.sock';
    $network = 'vendra-catalog-test-'.Str::lower(Str::random(10));
    $backend = $network.'-api';
    $storefront = $network.'-storefront';
    $directory = sys_get_temp_dir().'/'.$network;
    $docker = static fn (string ...$arguments): Process => new Process(['docker', '--host', $host, ...$arguments], timeout: 60);
    $containerId = static fn (): string => trim($docker('inspect', '--format', '{{.Id}}', $storefront)->mustRun()->getOutput());
    $shop = static fn (): string => $docker('exec', $storefront, 'node', '-e', <<<'JS'
        fetch('http://127.0.0.1:3000/en/shop/')
            .then(async response => {
                if (!response.ok) throw new Error('Shop returned HTTP ' + response.status);
                console.log(await response.text());
            })
            .catch(error => { console.error(error); process.exitCode = 1; });
        JS)->mustRun()->getOutput();

    $deployment = StorefrontDeployment::factory()
        ->for(Store::factory()->active())
        ->for(StorefrontImage::factory()->state(['image' => $image]), 'storefrontImage')
        ->create(['slug' => 'storefront', 'domain' => 'storefront.test']);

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
        expect($shop())->toContain('Private API garden roses', '/en/product/LIVE-ROSES/');

        $docker('exec', $backend, 'touch', '/tmp/catalog-empty')->mustRun();
        resolve(RedeployStoreStorefrontAction::class)->execute($deployment);

        expect($deployment->refresh()->status)->toBe(StorefrontDeploymentStatus::Ready)
            ->and($containerId())->not->toBe($originalContainer)
            ->and($shop())->toContain('No products are available in this selection.')->not->toContain('/en/product/LIVE-ROSES/');
    } finally {
        $docker('rm', '--force', $storefront, $backend)->run();
        $docker('network', 'rm', $network)->run();
        File::deleteDirectory($directory);
    }
});

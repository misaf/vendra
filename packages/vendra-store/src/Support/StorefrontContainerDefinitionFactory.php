<?php

declare(strict_types=1);

namespace Misaf\VendraStore\Support;

use Illuminate\Support\Str;
use JsonException;

/**
 * Docker payload details stay in the runtime adapter.
 */
final readonly class StorefrontContainerDefinitionFactory
{
    /**
     * The label that marks a container as placed by the platform.
     *
     * Labels cannot change in place, so renaming this orphans every existing
     * container until the estate is destroyed and redeployed.
     */
    public const string MANAGED_BY_LABEL = 'io.vendra.managed-by';

    public const string MANAGED_BY = 'vendra';

    /**
     * The label holding the storefront's routed domain, read back by reconciliation.
     */
    public const string DOMAIN_LABEL = 'io.vendra.domain';

    /**
     * The label holding the storefront's comma-separated alias domains, read back by reconciliation.
     */
    public const string ALIASES_LABEL = 'io.vendra.aliases';

    public const string CONFIGURATION_FINGERPRINT_LABEL = 'io.vendra.configuration-fingerprint';

    public function __construct(private StorefrontSettings $settings) {}

    /**
     * @throws JsonException
     */
    public function build(StorefrontProvisionRequest $request): StorefrontContainerDefinition
    {
        $port = $this->settings->port;

        return new StorefrontContainerDefinition(
            name: $this->settings->containerName($request->slug),
            image: $request->image,
            environment: $this->environment($request),
            labels: $this->labels($request, $port),
            port: $port,
            mounts: $this->mounts(),
            network: $this->settings->network,
            healthCheck: $this->healthCheck($port),
            logDriver: $this->settings->logDriver,
            logOptions: $this->settings->logOptions,
            resources: $this->settings->resources,
            securityOptions: ['no-new-privileges:true'],
        );
    }

    /**
     * @return array<string, string>
     *
     * @throws JsonException
     */
    private function environment(StorefrontProvisionRequest $request): array
    {
        $apiBase = rtrim($this->settings->resolvedApiUrl(), '/');

        $localization = $request->localization();

        return [
            ...($localization === null ? [] : ['VF_TENANT_LOCALE_SETTINGS' => json_encode(['default' => $localization], JSON_THROW_ON_ERROR)]),
            'NODE_ENV' => 'production',
            ...($apiBase === '' ? [] : ['VF_API_BASE' => Str::chopEnd($apiBase, '/api')]),
            ...($request->bffSecret === null ? [] : ['VF_BFF_SECRET' => $request->bffSecret]),
            'VF_JOURNAL_ENABLED' => $request->journalEnabled() ? '1' : '0',
            ...$request->commerceEnvironment(),
            'VF_ORIGIN' => 'https://'.$request->domain,
            'VF_STOREFRONT_PROFILE' => json_encode($request->publicProfile(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ...($this->settings->caFile === '' ? [] : ['NODE_EXTRA_CA_CERTS' => $this->settings->resolvedCaFile()]),
        ];
    }

    /**
     * Get the Traefik routing and ownership labels.
     *
     * The load balancer health check stops Traefik routing to an unhealthy container.
     *
     * @return array<string, string>
     *
     * @throws JsonException
     */
    private function labels(StorefrontProvisionRequest $request, int $port): array
    {
        $slug = $request->slug;
        $healthPath = $this->settings->healthPath;

        $labels = [
            'traefik.enable' => 'true',
            'traefik.docker.network' => $this->settings->network,

            "traefik.http.services.{$slug}.loadbalancer.server.port" => (string) $port,
            "traefik.http.services.{$slug}.loadbalancer.healthcheck.path" => $healthPath,
            "traefik.http.services.{$slug}.loadbalancer.healthcheck.interval" => '10s',
            "traefik.http.services.{$slug}.loadbalancer.healthcheck.timeout" => '3s',

            "traefik.http.routers.{$slug}.rule" => $this->routerRule([$request->domain, ...$request->aliases]),
            "traefik.http.routers.{$slug}.entrypoints" => 'websecure',
            "traefik.http.routers.{$slug}.tls" => 'true',

            // Ownership markers, so the platform never touches another container.
            self::MANAGED_BY_LABEL => self::MANAGED_BY,
            'io.vendra.slug' => $slug,
            self::DOMAIN_LABEL => $request->domain,
            self::ALIASES_LABEL => implode(',', $request->aliases),
            self::CONFIGURATION_FINGERPRINT_LABEL => $request->configurationFingerprint(),
        ];

        if ($this->settings->certResolver !== '') {
            $labels["traefik.http.routers.{$slug}.tls.certresolver"] = $this->settings->certResolver;
        }

        if ($this->settings->traefikMiddlewares !== '') {
            $labels["traefik.http.routers.{$slug}.middlewares"] = $this->settings->traefikMiddlewares;
        }

        return $labels;
    }

    /**
     * @param  list<string>  $domains
     */
    private function routerRule(array $domains): string
    {
        return implode(' || ', array_map(
            fn (string $domain): string => sprintf('Host(`%s`) || Host(`www.%s`)', $domain, $domain),
            $domains,
        ));
    }

    /** @return list<string> */
    private function healthCheck(int $port): array
    {
        $probe = sprintf(
            "fetch('http://127.0.0.1:%d%s').then(r=>{if(!r.ok)process.exit(1)}).catch(()=>process.exit(1))",
            $port,
            $this->settings->healthPath,
        );

        return ['CMD', 'node', '-e', $probe];
    }

    /**
     * @return list<array{Type: 'bind', Source: string, Target: string, ReadOnly: true}>
     */
    private function mounts(): array
    {
        $source = $this->settings->caMountSource();

        return $source === null ? [] : [[
            'Type' => 'bind',
            'Source' => $source,
            'Target' => $this->settings->resolvedCaFile(),
            'ReadOnly' => true,
        ]];
    }
}

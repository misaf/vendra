<?php

declare(strict_types=1);

namespace App\Providers;

use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\State\ProviderInterface;
use App\ApiState\IssueCartHandoffProcessor;
use App\ApiState\RedeemCartHandoffProcessor;
use App\ApiState\StorefrontSettingsProvider;
use App\Notifications\Auth\ResetPasswordNotification;
use App\Notifications\Auth\VerifyEmailNotification;
use App\Support\StorefrontCommerceOperations;
use App\Support\StorefrontLanguageInventory;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Auth\Notifications\VerifyEmail;
use Http\Discovery\Psr17Factory;
use Illuminate\Auth\Events\Authenticated;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Mcp\Server;
use Misaf\VendraCurrency\Models\Currency;
use Misaf\VendraLanguage\Models\Language;
use Misaf\VendraReseller\Models\Reseller;
use Misaf\VendraReseller\Support\TransactionSubscriptionCharger;
use Misaf\VendraStore\Actions\UpdateStorefrontConfigurationAction;
use Misaf\VendraStore\Contracts\StorefrontCommerceOperations as StorefrontCommerceOperationsContract;
use Misaf\VendraStore\Contracts\StorefrontLanguageInventory as StorefrontLanguageInventoryContract;
use Misaf\VendraStore\Contracts\StorefrontProvisioner;
use Misaf\VendraStore\Models\Store;
use Misaf\VendraStore\Models\StoreDomain;
use Misaf\VendraStore\Models\StorefrontDeployment;
use Misaf\VendraStore\Observers\StoreDomainObserver;
use Misaf\VendraStore\Services\ContainerStorefrontProvisioner;
use Misaf\VendraStore\Support\StorefrontSettings;
use Misaf\VendraSupport\Context\RequestJobContext;
use Misaf\VendraSupport\Contracts\SubscriptionCharger;
use Misaf\VendraUser\Models\User;
use Spatie\Activitylog\Contracts\Activity;
use Symfony\AI\McpBundle\Controller\McpController;
use Symfony\AI\McpBundle\Http\MiddlewareFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(StorefrontSettingsProvider::class, ProviderInterface::class);

        $this->app->bind(Authenticatable::class, User::class);
        $this->app->bind(ResetPassword::class, ResetPasswordNotification::class);
        $this->app->bind(VerifyEmail::class, VerifyEmailNotification::class);

        // Collect subscription payments through vendra-transaction.
        $this->app->singleton(SubscriptionCharger::class, TransactionSubscriptionCharger::class);

        $this->registerStorefrontProvisioning();
        $this->app->bind(StorefrontLanguageInventoryContract::class, StorefrontLanguageInventory::class);
        $this->app->bind(StorefrontCommerceOperationsContract::class, StorefrontCommerceOperations::class);
        $this->app->tag([IssueCartHandoffProcessor::class, RedeemCartHandoffProcessor::class], ProcessorInterface::class);
    }

    public function boot(): void
    {
        DevCommands::artisan('queue:listen --queue=default,transactional-email,storefronts --tries=1 --timeout=0', 'queue');
        DevCommands::artisan('schedule:work', 'scheduler');
        DevCommands::except('server', 'vite', 'horizon');

        Relation::morphMap([
            'reseller' => Reseller::class,
        ]);

        URL::forceScheme('https');
        Model::shouldBeStrict();
        DB::prohibitDestructiveCommands(app()->isProduction());
        Password::defaults(fn () => Password::min(8));

        StoreDomain::observe(StoreDomainObserver::class);

        $this->syncStorefrontCurrency();
        Language::updating(static function (Language $language): void {
            if (! $language->active || $language->isDirty('locale')) {
                StorefrontLanguageInventory::guardRemoval($language);
            }
        });
        Language::deleting(StorefrontLanguageInventory::guardRemoval(...));
        StorefrontDeployment::saved(static function (StorefrontDeployment $deployment): void {
            $policy = $deployment->configuration['localization'] ?? null;
            $previous = Arr::get($deployment->getOriginal(), 'configuration.localization');
            if ($policy === $previous || ! config()->boolean('activitylog.enabled', true)) {
                return;
            }

            $deployment->store()->firstOrFail()->execute(fn (): ?Activity => activity('storefront')
                ->performedOn($deployment)
                ->event('storefront-localization')
                ->withProperties(['old' => $previous, 'new' => $policy])
                ->log('storefront-localization'));
        });

        $this->registerMcpControllerCompatibility();
        $this->configureRateLimiting();
        $this->configureAuthLogging();

        Sanctum::authenticateAccessTokensUsing(static function (PersonalAccessToken $token, bool $isValid): bool {
            if (! $isValid || $token->name !== User::STOREFRONT_SESSION_TOKEN) {
                return $isValid;
            }

            $request = request();
            $customer = $token->tokenable;

            if (! $request->routeIs(
                'storefront.customer-session.show',
                'storefront.customer-session.destroy',
                'storefront.ordering.show',
                'storefront.ordering.update',
                'storefront.ordering.review',
                'storefront.ordering.place',
                '_api_/api/customers/wishlists_get_collection',
                '_api_/api/customers/saved-items_post',
                '_api_/api/customers/saved-items/{id}_delete',
                '_api_/api/sales/orders_get_collection',
                '_api_/api/sales/orders/{id}_get',
            )
                || $token->expires_at === null
                || ! $token->can(User::STOREFRONT_SESSION_ABILITY)
                || ! $customer instanceof User
                || ! $customer->mayUseStorefrontSession()) {
                return false;
            }

            $request->attributes->set(PersonalAccessToken::class, $token);

            return true;
        });
    }

    /**
     * Rebind the MCP controller with the `MiddlewareFactory` that mcp-bundle 0.12 requires.
     */
    private function registerMcpControllerCompatibility(): void
    {
        $this->app->booted(function (Application $app): void {
            $psr17Factory = new Psr17Factory;
            $psrHttpFactory = new PsrHttpFactory(
                $psr17Factory,
                $psr17Factory,
                $psr17Factory,
                $psr17Factory,
            );

            $app->singleton(McpController::class, static fn (Application $application): McpController => new McpController(
                $application->make(Server::class),
                $psrHttpFactory,
                new HttpFoundationFactory,
                $psr17Factory,
                $psr17Factory,
                new MiddlewareFactory,
            ));
        });
    }

    /**
     * Bind the storefront provisioner and its settings, read fresh on each resolve.
     */
    private function registerStorefrontProvisioning(): void
    {
        $this->app->bind(StorefrontSettings::class, static fn (): StorefrontSettings => StorefrontSettings::fromConfig());

        $this->app->bind(StorefrontProvisioner::class, ContainerStorefrontProvisioner::class);
    }

    /**
     * Publish a store's new default currency on its managed storefront.
     */
    private function syncStorefrontCurrency(): void
    {
        Currency::saved(static function (Currency $currency): void {
            if ($currency->tenant_id === null || ! $currency->is_default || ! $currency->active) {
                return;
            }

            if (! $currency->wasRecentlyCreated && ! $currency->wasChanged(['code', 'active', 'is_default'])) {
                return;
            }

            $deployment = Store::query()->find($currency->tenant_id)?->storefrontDeployment()->first();

            if ($deployment instanceof StorefrontDeployment) {
                resolve(UpdateStorefrontConfigurationAction::class)->execute($deployment, ['storefront_price_currency' => $currency->code]);
            }
        });
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('mcp', static function (Request $request): Limit {
            $actor = $request->user()?->getAuthIdentifier();

            return Limit::perMinute(60)->by(
                is_int($actor) || is_string($actor) ? "user:{$actor}" : "ip:{$request->ip()}",
            );
        });
    }

    private function configureAuthLogging(): void
    {
        Event::listen(Authenticated::class, static function (Authenticated $event): void {
            $actorId = $event->user->getAuthIdentifier();

            new RequestJobContext(
                actorId: is_int($actorId) || is_string($actorId) ? $actorId : null,
                actorType: $event->guard,
            )->add();
        });

        Event::listen(Failed::class, static function (Failed $event): void {
            new RequestJobContext(
                operation: 'auth_failed',
                actorType: $event->guard,
            )->scope(static fn () => Log::warning('Authentication attempt failed.'));
        });

        Event::listen(Lockout::class, static function (Lockout $event): void {
            new RequestJobContext(operation: 'auth_lockout')
                ->scope(static fn () => Log::warning('Authentication lockout triggered.'));
        });
    }
}

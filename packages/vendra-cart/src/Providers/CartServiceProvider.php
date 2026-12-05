<?php

declare(strict_types=1);

namespace Misaf\VendraCart\Providers;

use Composer\InstalledVersions;
use Filament\Panel;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\Facades\Config;
use Misaf\VendraCart\CartPlugin;
use Misaf\VendraCart\Console\Commands\PruneExpiredCartsCommand;
use Misaf\VendraCart\Console\Commands\SeedCommand;
use Misaf\VendraCart\Settings\CartSettings;
use Misaf\VendraSupport\Filament\Concerns\ResolvesConfiguredPanels;
use Misaf\VendraSupport\Settings\RegistersSettings;
use Misaf\VendraSupport\Tenancy\TenantSeeders;
use Misaf\VendraSupport\Tenancy\TenantTableRegistry;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class CartServiceProvider extends PackageServiceProvider
{
    use RegistersSettings;
    use ResolvesConfiguredPanels;

    public function configurePackage(Package $package): void
    {
        $package
            ->name('vendra-cart')
            ->hasConfigFile()
            ->hasTranslations()
            ->hasMigrations([
                'create_carts_table',
                'create_cart_handoffs_table',
            ])
            ->hasConsoleCommands(
                PruneExpiredCartsCommand::class,
                SeedCommand::class,
            )
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command->askToStarRepoOnGitHub('misaf/vendra-cart');
            });
    }

    public function packageRegistered(): void
    {
        $this->registerSettings([CartSettings::class], __DIR__.'/../../database/settings');

        Panel::configureUsing(function (Panel $panel): void {
            if (! $this->shouldRegisterOnPanel($panel->getId(), CartPlugin::ID)) {
                return;
            }

            $panel->plugin(CartPlugin::make());
        });
    }

    public function packageBooted(): void
    {
        $this->app->make(TenantTableRegistry::class)->register('carts', 'cart_handoffs');
        $this->app->make(TenantSeeders::class)->register(SeedCommand::class, priority: 58);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            if (! Config::boolean('vendra-cart.schedule.enabled', true)) {
                return;
            }

            $schedule->command(PruneExpiredCartsCommand::class)
                ->cron(Config::string('vendra-cart.schedule.cron', '0 0 * * *'))
                ->withoutOverlapping();
        });

        AboutCommand::add('Vendra Cart', fn (): array => ['Version' => InstalledVersions::getPrettyVersion('misaf/vendra-cart')]);
    }
}

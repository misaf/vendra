<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Misaf\VendraStore\Enums\StorefrontDeploymentStatus;
use Misaf\VendraStore\Enums\StorefrontDesiredState;
use Misaf\VendraSupport\Database\BackedEnumColumns;
use Misaf\VendraTenant\Enums\TenantProvisioningStatus;

return new class extends Migration
{
    private const array TABLES = [
        'stores' => [
            'provisioning_status' => ['enum' => TenantProvisioningStatus::class, 'default' => TenantProvisioningStatus::Ready],
        ],
        'storefront_deployments' => [
            'status' => ['enum' => StorefrontDeploymentStatus::class],
            'desired_state' => ['enum' => StorefrontDesiredState::class, 'default' => StorefrontDesiredState::Running],
        ],
    ];

    public function up(): void
    {
        BackedEnumColumns::change(self::TABLES, constrain: true);
    }

    public function down(): void
    {
        BackedEnumColumns::change(self::TABLES, constrain: false);
    }
};

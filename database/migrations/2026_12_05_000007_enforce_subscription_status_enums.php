<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Misaf\VendraSubscription\Enums\SubscriptionPaymentStatus;
use Misaf\VendraSubscription\Enums\SubscriptionStatus;
use Misaf\VendraSupport\Database\BackedEnumColumns;

return new class extends Migration
{
    private const array TABLES = [
        'subscriptions' => [
            'status' => ['enum' => SubscriptionStatus::class],
        ],
        'subscription_payments' => [
            'status' => ['enum' => SubscriptionPaymentStatus::class, 'default' => SubscriptionPaymentStatus::Pending],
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

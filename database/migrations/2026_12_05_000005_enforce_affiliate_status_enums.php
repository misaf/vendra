<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Misaf\VendraAffiliate\Enums\AffiliateStatusEnum;
use Misaf\VendraAffiliate\Enums\CommissionStatusEnum;
use Misaf\VendraAffiliate\Enums\PayoutStatusEnum;
use Misaf\VendraSupport\Database\BackedEnumColumns;

return new class extends Migration
{
    private const array TABLES = [
        'affiliates' => [
            'status' => ['enum' => AffiliateStatusEnum::class, 'default' => AffiliateStatusEnum::Active],
        ],
        'affiliate_commissions' => [
            'status' => ['enum' => CommissionStatusEnum::class, 'default' => CommissionStatusEnum::Pending],
        ],
        'affiliate_payouts' => [
            'status' => ['enum' => PayoutStatusEnum::class, 'default' => PayoutStatusEnum::Pending],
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

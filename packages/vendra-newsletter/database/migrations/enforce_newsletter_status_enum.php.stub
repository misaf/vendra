<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Misaf\VendraNewsletter\Enums\NewsletterStatusEnum;
use Misaf\VendraSupport\Database\BackedEnumColumns;

return new class extends Migration
{
    private const array TABLES = [
        'newsletters' => [
            'status' => ['enum' => NewsletterStatusEnum::class, 'default' => NewsletterStatusEnum::Draft],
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

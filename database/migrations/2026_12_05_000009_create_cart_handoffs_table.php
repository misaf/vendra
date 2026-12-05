<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Misaf\VendraSupport\Tenancy\TenantSchema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_handoffs', function (Blueprint $table): void {
            $table->id();
            TenantSchema::addTenantColumn($table);
            $table->char('token_hash', 64)->unique();
            $table->char('currency_code', 3);
            $table->json('lines');
            $table->timestampTz('expires_at')->index();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_handoffs');
    }
};

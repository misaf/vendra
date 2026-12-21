<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->char('replay_key', 64)->nullable()->unique();
            $table->char('replay_payload_hash', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->dropUnique(['replay_key']);
            $table->dropColumn(['replay_key', 'replay_payload_hash']);
        });
    }
};

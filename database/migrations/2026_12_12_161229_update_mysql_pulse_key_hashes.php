<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Laravel\Pulse\Support\PulseMigration;

return new class extends PulseMigration
{
    public function up(): void
    {
        $connection = DB::connection($this->getConnection());

        if ($connection->getDriverName() !== 'mysql') {
            return;
        }

        foreach (['pulse_values', 'pulse_entries', 'pulse_aggregates'] as $table) {
            $columns = $connection->getSchemaBuilder()->getColumns($table);
            $keyHash = collect($columns)->firstWhere('name', 'key_hash');

            if (! str_contains(strtolower($keyHash['generation']['expression'] ?? ''), 'md5(')) {
                continue;
            }

            $wrappedTable = $connection->getQueryGrammar()->wrapTable($table);

            $connection->statement("ALTER TABLE {$wrappedTable} MODIFY COLUMN key_hash BINARY(32) GENERATED ALWAYS AS (UNHEX(SHA2(`key`, 256))) VIRTUAL, ALGORITHM=COPY");
        }
    }

    /**
     * Keep hashes readable on both MySQL 8.4 and 9.7 after rollback.
     */
    public function down(): void {}
};

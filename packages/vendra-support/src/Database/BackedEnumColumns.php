<?php

declare(strict_types=1);

namespace Misaf\VendraSupport\Database;

use BackedEnum;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class BackedEnumColumns
{
    /** @param  array<string, array<string, array{enum: class-string<BackedEnum>, default?: BackedEnum}>>  $tables */
    public static function change(array $tables, bool $constrain): void
    {
        if ($constrain) {
            self::verifyExistingValues($tables);
        }

        foreach ($tables as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns, $constrain): void {
                foreach ($columns as $name => $definition) {
                    $column = $constrain
                        ? $blueprint->enum($name, self::values(Arr::get($definition, 'enum')))
                        : $blueprint->string($name);

                    $default = Arr::get($definition, 'default');
                    if ($default !== null) {
                        $column->default($default->value);
                    }

                    $column->change();
                }
            });
        }
    }

    /** @param  array<string, array<string, array{enum: class-string<BackedEnum>, default?: BackedEnum}>>  $tables */
    private static function verifyExistingValues(array $tables): void
    {
        foreach ($tables as $table => $columns) {
            foreach ($columns as $name => $definition) {
                $values = self::values(Arr::get($definition, 'enum'));
                $existing = DB::table($table)->distinct()->limit(count($values) + 1)->pluck($name);

                throw_if(
                    $existing->contains(static fn (mixed $value): bool => ! in_array($value, $values, true)),
                    RuntimeException::class,
                    "Cannot constrain {$table}.{$name} while it contains values outside its domain enum.",
                );
            }
        }
    }

    /**
     * @param  class-string<BackedEnum>  $enum
     * @return list<string>
     */
    private static function values(string $enum): array
    {
        return array_map(static fn (BackedEnum $case): string => (string) $case->value, $enum::cases());
    }
}

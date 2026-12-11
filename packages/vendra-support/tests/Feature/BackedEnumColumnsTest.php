<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Misaf\VendraSupport\Database\BackedEnumColumns;

enum EnumColumnFixtureStatus: string
{
    case Draft = 'draft';
    case Ready = 'ready';
}

beforeEach(function (): void {
    Schema::create('enum_column_test_records', function (Blueprint $table): void {
        $table->id();
        $table->string('status')->default(EnumColumnFixtureStatus::Draft->value)->index();
    });
});

it('preserves rows, defaults and indexes when enforcing and rolling back enum values', function (): void {
    $tables = [
        'enum_column_test_records' => [
            'status' => ['enum' => EnumColumnFixtureStatus::class, 'default' => EnumColumnFixtureStatus::Draft],
        ],
    ];
    $records = DB::table('enum_column_test_records');
    $records->insert(['status' => 'ready']);

    BackedEnumColumns::change($tables, constrain: true);
    $records->insert(['id' => 2]);

    expect($records->orderBy('id')->pluck('status')->all())->toBe(['ready', 'draft'])
        ->and(Schema::hasIndex('enum_column_test_records', ['status']))->toBeTrue()
        ->and(fn () => $records->insert(['status' => 'outside']))->toThrow(QueryException::class);

    BackedEnumColumns::change($tables, constrain: false);
    $records->insert(['status' => 'outside']);

    expect($records->count())->toBe(3);
});

it('refuses to constrain a column containing an unrecognized legacy status', function (): void {
    $tables = ['enum_column_test_records' => ['status' => ['enum' => EnumColumnFixtureStatus::class]]];
    $records = DB::table('enum_column_test_records');
    $records->insert(['status' => 'legacy']);

    expect(fn () => BackedEnumColumns::change($tables, constrain: true))
        ->toThrow(RuntimeException::class, 'enum_column_test_records.status')
        ->and($records->sole()->status)->toBe('legacy');
});

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Misaf\VendraInquiry\Database\Factories\InquiryFactory;

it('creates the inquiries table', function (): void {
    Schema::dropIfExists('inquiries');

    /** @var Migration $migration */
    $migration = require __DIR__.'/../../database/migrations/create_inquiries_table.php.stub';

    $migration->up();

    expect(Schema::hasColumns('inquiries', [
        'name',
        'email',
        'phone',
        'occasion',
        'message',
        'status',
        'source',
        'locale',
        'metadata',
        'answered_at',
        'deleted_at',
    ]))->toBeTrue();

    $migration->down();

    expect(Schema::hasTable('inquiries'))->toBeFalse();
});

it('preserves existing inquiries when adding and rolling back replay fields', function (): void {
    /** @var Migration $migration */
    $migration = require __DIR__.'/../../database/migrations/add_replay_fields_to_inquiries_table.php.stub';
    makeCurrentTestTenant();
    $inquiry = InquiryFactory::new()->createOne();
    $migration->down();

    $migration->up();

    expect(Schema::hasIndex('inquiries', ['replay_key'], 'unique'))->toBeTrue()
        ->and(DB::table('inquiries')->where('id', $inquiry->id)->first()->replay_key)->toBeNull();

    $migration->down();

    expect(DB::table('inquiries')->where('id', $inquiry->id)->value('message'))->toBe($inquiry->message);
});

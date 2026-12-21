<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Misaf\VendraInquiry\Models\Inquiry;
use Misaf\VendraInquiry\States\Open;

beforeEach(function (): void {
    makeCurrentTestTenant();
});

it('accepts a contact enquiry from an unauthenticated visitor', function (): void {
    $message = "Two weddings in Mordad.\n\nDo you still have dates?";

    $this->postJson('/api/support/inquiries', [
        'name' => 'Nasrin K.',
        'email' => 'nasrin@example.com',
        'message' => $message,
        'phone' => '+98 21 8877 0134',
        'occasion' => 'wedding',
        'preferredLocale' => 'fa',
    ])->assertNoContent();

    $inquiry = Inquiry::query()->firstOrFail();

    expect($inquiry->name)->toBe('Nasrin K.')
        ->and($inquiry->email)->toBe('nasrin@example.com')
        ->and($inquiry->message)->toBe($message)
        ->and($inquiry->occasion)->toBe('wedding')
        ->and($inquiry->locale)->toBe('fa')
        ->and($inquiry->source)->toBe('storefront')
        ->and($inquiry->status)->toBeInstanceOf(Open::class);
});

it('rejects an enquiry the studio could not answer', function (array $payload): void {
    $this->postJson('/api/support/inquiries', $payload)->assertUnprocessable();

    expect(Inquiry::query()->count())->toBe(0);
})->with([
    'no name' => [['email' => 'nasrin@example.com', 'message' => 'Do you deliver on Fridays?']],
    'bad email' => [['name' => 'Nasrin K.', 'email' => 'not-an-email', 'message' => 'Do you deliver on Fridays?']],
    'no message' => [['name' => 'Nasrin K.', 'email' => 'nasrin@example.com']],
    'empty message' => [['name' => 'Nasrin K.', 'email' => 'nasrin@example.com', 'message' => '']],
    'unconfigured occasion' => [['name' => 'Nasrin K.', 'email' => 'nasrin@example.com', 'message' => 'Do you deliver on Fridays?', 'occasion' => 'birthday']],
]);

it('replays an accepted inquiry and rejects a different message with the same key', function (): void {
    $payload = ['name' => 'Nasrin K.', 'email' => 'nasrin@example.com', 'message' => 'Do you deliver on Fridays?'];
    $headers = ['Idempotency-Key' => (string) Str::uuid()];

    $this->postJson('/api/support/inquiries', $payload, $headers)->assertNoContent();
    $this->postJson('/api/support/inquiries', $payload, $headers)->assertNoContent();
    $this->postJson('/api/support/inquiries', [...$payload, 'message' => 'Do you deliver on Thursdays?'], $headers)
        ->assertConflict();

    $inquiry = Inquiry::query()->sole();
    expect($inquiry->message)->toBe($payload['message']);

    $inquiry->delete();
    $this->postJson('/api/support/inquiries', $payload, $headers)->assertNoContent();
    expect(Inquiry::withTrashed()->sole()->trashed())->toBeTrue();
});

it('scopes inquiry replay to the current tenant', function (): void {
    $payload = ['name' => 'Nasrin K.', 'email' => 'nasrin@example.com', 'message' => 'Do you deliver on Fridays?'];
    $headers = ['Idempotency-Key' => (string) Str::uuid()];

    $this->postJson('/api/support/inquiries', $payload, $headers)->assertNoContent();
    $firstId = Inquiry::query()->sole()->id;

    switchToTestTenant(createTestTenant());

    $this->postJson('/api/support/inquiries', $payload, $headers)->assertNoContent();
    $this->postJson('/api/support/inquiries', $payload, $headers)->assertNoContent();
    expect(Inquiry::query()->sole()->id)->not->toBe($firstId);
});

it('rejects an invalid inquiry idempotency key before creating a record', function (string $key): void {
    $this->postJson('/api/support/inquiries', [
        'name' => 'Nasrin K.',
        'email' => 'nasrin@example.com',
        'message' => 'Do you deliver on Fridays?',
    ], ['Idempotency-Key' => $key])->assertUnprocessable();

    expect(Inquiry::query()->count())->toBe(0);
})->with(['invalid key' => 'invalid', 'multiple keys' => '86e0e73a-b48a-475d-8a77-1a622223a0e7, 86e0e73a-b48a-475d-8a77-1a622223a0e7']);

it('does not take the source from the payload', function (): void {
    $this->postJson('/api/support/inquiries', [
        'name' => 'Nasrin K.',
        'email' => 'nasrin@example.com',
        'message' => 'Do you deliver on Fridays?',
        'source' => 'spoofed',
    ])->assertNoContent();

    expect(Inquiry::query()->firstOrFail()->source)->toBe('storefront');
});

it('exposes no way to read enquiries back', function (): void {
    $this->postJson('/api/support/inquiries', [
        'name' => 'Nasrin K.',
        'email' => 'nasrin@example.com',
        'message' => 'Do you deliver on Fridays?',
    ])->assertNoContent();

    $this->getJson('/api/support/inquiries', ['Accept' => 'application/ld+json'])
        ->assertStatus(405);
});

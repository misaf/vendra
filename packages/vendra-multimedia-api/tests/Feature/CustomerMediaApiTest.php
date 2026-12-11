<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Misaf\VendraMultimedia\Models\Multimedia;

beforeEach(function (): void {
    makeCurrentTestTenant();
    Storage::fake('local');
    Storage::fake('public');
});

it('returns a private media reference owned by the authenticated customer', function (): void {
    $customer = createTestUser();

    $response = $this->actingAs($customer)
        ->withHeaders(['Accept' => 'application/ld+json', 'Content-Type' => 'multipart/form-data'])
        ->post('/api/customer/media', ['file' => UploadedFile::fake()->image('inspiration.png', 100, 100)])
        ->assertCreated()
        ->assertJsonPath('mimeType', 'image/png')
        ->assertJsonMissingPath('url');

    $media = Multimedia::query()->sole();
    Storage::disk('local')->assertExists($media->getPathRelativeToRoot());
    Storage::disk('public')->assertMissing($media->getPathRelativeToRoot());

    expect($media->model_id)->toBe($customer->getKey())
        ->and($media->model_type)->toBe($customer->getMorphClass())
        ->and($media->disk)->toBe('local')
        ->and($media->conversions_disk)->toBe('local');

    $response->assertJsonPath('id', $media->uuid);
    $this->getJson("/api/customer/media/{$media->uuid}", ['Accept' => 'application/ld+json'])
        ->assertOk()
        ->assertJsonPath('id', $media->uuid)
        ->assertJsonMissingPath('url');

    $this->getJson("/api/content/multimedia/{$media->id}", ['Accept' => 'application/ld+json'])->assertNotFound();
});

it('rejects private media reads from a different customer or tenant', function (): void {
    $owner = createTestUser();
    $otherCustomer = createTestUser();
    $this->actingAs($owner)
        ->withHeaders(['Accept' => 'application/ld+json', 'Content-Type' => 'multipart/form-data'])
        ->post('/api/customer/media', ['file' => UploadedFile::fake()->image('private.jpg', 64, 64)])
        ->assertCreated();

    $url = '/api/customer/media/'.Multimedia::query()->sole()->uuid;
    $headers = ['Accept' => 'application/ld+json'];

    $this->actingAs($otherCustomer)->getJson($url, $headers)->assertNotFound();

    makeCurrentTestTenant();
    $this->actingAs(createTestUser())->getJson($url, $headers)->assertNotFound();
    $this->actingAs($owner)->getJson($url, $headers)->assertNotFound();
});

it('rejects invalid customer uploads before writing any file', function (Closure $file): void {
    $this->actingAs(createTestUser())
        ->withHeaders(['Accept' => 'application/json', 'Content-Type' => 'multipart/form-data'])
        ->post('/api/customer/media', ['file' => $file()])
        ->assertUnprocessable()
        ->assertJsonPath('violations.0.propertyPath', 'file');

    $this->assertDatabaseCount('media', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with([
    'non-image' => [fn () => UploadedFile::fake()->createWithContent('fake.png', 'plain text')],
    'too large' => [fn () => UploadedFile::fake()->image('large.jpg')->size(5121)],
]);

it('requires authentication for customer media uploads', function (): void {
    $this->withHeaders(['Accept' => 'application/json', 'Content-Type' => 'multipart/form-data'])
        ->post('/api/customer/media', ['file' => UploadedFile::fake()->image('guest.jpg')])
        ->assertUnauthorized();

    $this->assertDatabaseCount('media', 0);
});

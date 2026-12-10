<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Misaf\VendraStore\Services\StoreDomainFinder;
use Misaf\VendraUser\Models\User;

require __DIR__.'/../../vendor/autoload.php';

$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$request = Request::create(Arr::get($input, 'url'), 'POST', server: [
    'CONTENT_TYPE' => 'application/json',
    'HTTP_ACCEPT' => 'application/json',
    'HTTP_IDEMPOTENCY_KEY' => Arr::get($input, 'key'),
], content: json_encode(Arr::get($input, 'payload'), JSON_THROW_ON_ERROR));

$app = require __DIR__.'/../../bootstrap/app.php';
$app->instance('request', $request);
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

// Set the authenticated customer as Laravel's actingAs() does in the first process.
$tenant = resolve(StoreDomainFinder::class)->findForRequest($request);
throw_if($tenant === null, RuntimeException::class, 'The checkout fixture store could not be resolved.');
$customer = $tenant->execute(fn (): User => User::query()->findOrFail(Arr::get($input, 'customerId')));
Auth::guard('sanctum')->setUser($customer);

$response = $kernel->handle($request);
$kernel->terminate($request, $response);

echo json_encode([
    'status' => $response->getStatusCode(),
    'body' => $response->getContent(),
], JSON_THROW_ON_ERROR);

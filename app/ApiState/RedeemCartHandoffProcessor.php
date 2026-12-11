<?php

declare(strict_types=1);

namespace App\ApiState;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Actions\RedeemCartHandoffAction;
use App\ApiResource\RedeemedCartHandoffResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Misaf\VendraSupport\Contracts\TenantResolver;
use Misaf\VendraUser\Models\User;

/** @implements ProcessorInterface<null, RedeemedCartHandoffResource> */
final readonly class RedeemCartHandoffProcessor implements ProcessorInterface
{
    public function __construct(
        private CartHandoffPayload $payload,
        private TenantResolver $tenants,
        private RedeemCartHandoffAction $redeem,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): RedeemedCartHandoffResource
    {
        $request = Arr::get($context, 'request');
        abort_unless($request instanceof Request, 400);

        $customer = $request->user();
        $tenantId = $this->tenants->currentId();
        abort_unless($customer instanceof User && $tenantId !== null && $customer->tenant_id === $tenantId, 404);

        $data = $this->payload->validate($request, [
            'token' => ['required', 'string', 'regex:/\A[0-9a-f]{64}\z/'],
        ]);
        $token = Arr::string($data, 'token');
        $redeemed = $this->redeem->execute($token, $customer);
        abort_if($redeemed === null, 404);

        return new RedeemedCartHandoffResource(
            cartToken: Arr::get($redeemed, 'cart')->token,
            currencyCode: Arr::get($redeemed, 'currencyCode'),
            lines: array_map(static fn (array $line): array => [
                'productId' => Arr::get($line, 'quote')->product->id,
                'quantity' => Arr::get($line, 'quantity'),
                'unitMinorAmount' => Arr::get($line, 'quote')->unitAmount,
            ], Arr::get($redeemed, 'lines')),
        );
    }
}

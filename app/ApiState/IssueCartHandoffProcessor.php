<?php

declare(strict_types=1);

namespace App\ApiState;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\CartHandoffResource;
use App\Support\CartHandoffQuotes;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Misaf\VendraCart\Actions\IssueCartHandoffAction;
use Misaf\VendraProduct\Models\ProductPrice;
use UnexpectedValueException;

/** @implements ProcessorInterface<null, CartHandoffResource> */
final readonly class IssueCartHandoffProcessor implements ProcessorInterface
{
    public function __construct(
        private CartHandoffPayload $payload,
        private CartHandoffQuotes $quotes,
        private IssueCartHandoffAction $issue,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CartHandoffResource
    {
        $request = Arr::get($context, 'request');
        abort_unless($request instanceof Request, 400);

        $data = $this->payload->validate($request, [
            'currencyCode' => ['nullable', 'string', 'regex:/\A[A-Za-z]{3}\z/'],
            'lines' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'lines.*' => ['required', 'array:productId,quantity'],
            'lines.*.productId' => ['required', 'integer', 'min:1', 'distinct'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);
        $currency = Arr::get($data, 'currencyCode');
        $currencyCode = is_string($currency) ? mb_strtoupper($currency) : ProductPrice::defaultCurrencyCode();
        $lines = [];

        foreach (Arr::array($data, 'lines') as $line) {
            throw_unless(is_array($line), UnexpectedValueException::class, 'Expected a validated cart handoff line.');

            $productId = filter_var(Arr::get($line, 'productId'), FILTER_VALIDATE_INT);
            $quantity = filter_var(Arr::get($line, 'quantity'), FILTER_VALIDATE_INT);
            throw_if($productId === false || $quantity === false, UnexpectedValueException::class, 'Expected a product ID and quantity.');

            $lines[] = ['productId' => $productId, 'quantity' => $quantity];
        }

        $this->quotes->forSelection($lines, $currencyCode);
        $issued = $this->issue->execute($lines, $currencyCode);

        return new CartHandoffResource(token: $issued->token, expiresAt: $issued->expiresAt->toAtomString());
    }
}

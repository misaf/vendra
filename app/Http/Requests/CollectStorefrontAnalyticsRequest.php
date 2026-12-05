<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Money\Currencies\ISOCurrencies;

final class CollectStorefrontAnalyticsRequest extends FormRequest
{
    private const array ATTRIBUTION = ['source', 'medium', 'campaign', 'content', 'term', 'referrer_host'];

    private const array EVENT_PARAMETERS = [
        'page_view' => ['page_type', 'page_path', ...self::ATTRIBUTION],
        'view_item_list' => ['item_list_id', 'item_list_name', 'items'],
        'select_item' => ['item_list_id', 'item_list_name', 'items'],
        'view_item' => ['items', 'value'],
        'add_to_cart' => ['items', 'value'],
        'remove_from_cart' => ['items', 'value'],
        'view_cart' => ['items', 'value'],
        'add_shipping_info' => ['items', 'value', 'shipping_tier'],
        'begin_checkout' => ['items', 'value'],
        'add_payment_info' => ['payment_type', 'value'],
        'order_placed' => ['transaction_id', 'value', 'payment_type', 'payment_status', 'items'],
        'payment_result' => ['transaction_id', 'status'],
        'purchase' => ['transaction_id', 'value', 'payment_type', 'items', ...self::ATTRIBUTION],
        'search' => ['search_term', 'results'],
        'filter' => ['filter_id', 'value', 'action'],
        'add_to_wishlist' => ['items'],
        'reminder_created' => ['occasion', 'calendar', 'days_before', 'channel'],
        'top_up' => ['value'],
        'login' => ['method'],
        'code_resent' => [],
        'language_switch' => ['to'],
        'order_again' => ['transaction_id'],
        'contact_whatsapp' => [],
        'generate_lead' => ['lead_source'],
    ];

    protected function prepareForValidation(): void
    {
        // A string passed to sendBeacon uses text/plain and avoids a CORS preflight.
        abort_unless($this->isJson() || $this->getContentTypeFormat() === 'txt', 415);
        abort_if(strlen($this->getContent()) > 65536, 413);
    }

    /**
     * @return array{payload: array<array-key, mixed>}
     */
    public function validationData(): array
    {
        return ['payload' => $this->json()->all()];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $currencyCodes = [];
        foreach (new ISOCurrencies as $currency) {
            $currencyCodes[] = $currency->getCode();
        }

        $rules = [
            'payload' => ['array:events'],
            'payload.events' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'payload.events.*.event' => ['required', 'string', Rule::in(array_keys(self::EVENT_PARAMETERS))],
            'payload.events.*.at' => ['required', 'date_format:Y-m-d\\TH:i:s.v\\Z'],
            'payload.events.*.language' => ['required', 'string', 'regex:/\A[A-Za-z]{2,3}(?:-[A-Za-z0-9]{2,8}){0,3}\z/'],
            'payload.events.*.currency' => ['required', 'string', Rule::in($currencyCodes)],
        ];

        $events = Arr::get($this->validationData(), 'payload.events');

        if (! is_array($events) || ! array_is_list($events) || count($events) > 20) {
            return $rules;
        }

        foreach ($events as $index => $event) {
            $name = is_array($event) ? Arr::get($event, 'event') : null;
            $name = is_string($name) ? $name : '';
            $parameters = self::EVENT_PARAMETERS[$name] ?? [];
            $prefix = "payload.events.{$index}";
            $rules[$prefix] = ['required', 'array:'.implode(',', ['event', 'at', 'language', 'currency', ...$parameters])];

            foreach ($parameters as $parameter) {
                $rules["{$prefix}.{$parameter}"] = $this->parameterRules($parameter, $name);
            }
        }

        return $rules + [
            'payload.events.*.items.*' => ['array:item_id,item_name,item_category,item_list_name,price,quantity,index'],
            'payload.events.*.items.*.item_id' => ['nullable', 'string', 'max:100'],
            'payload.events.*.items.*.item_name' => ['nullable', 'string', 'max:100'],
            'payload.events.*.items.*.item_category' => ['nullable', 'string', 'max:100'],
            'payload.events.*.items.*.item_list_name' => ['nullable', 'string', 'max:100'],
            'payload.events.*.items.*.price' => ['nullable', 'numeric', 'min:0'],
            'payload.events.*.items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'payload.events.*.items.*.index' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return list<string>
     */
    private function parameterRules(string $parameter, string $event): array
    {
        return match ($parameter) {
            'items' => ['nullable', 'array', 'list', 'max:100'],
            'value' => $event === 'filter' ? ['nullable', 'string', 'max:100'] : ['nullable', 'numeric', 'min:0'],
            'transaction_id' => [
                $event === 'purchase' ? 'required' : 'nullable',
                'string',
                'regex:/\A[A-Za-z0-9_-]{1,100}\z/',
            ],
            'results', 'days_before' => ['nullable', 'integer', 'min:0'],
            'page_path' => ['nullable', 'string', 'max:255', 'regex:~\A/(?!/)[^?#\s]*\z~u'],
            'referrer_host' => ['nullable', 'string', 'max:253', 'regex:/\A[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\z/i'],
            'source', 'medium', 'campaign', 'content', 'term', 'search_term' => [
                'nullable', 'string', 'max:100', 'not_regex:/@|\p{Nd}[\p{Nd}\s-]{6,}/u',
            ],
            default => ['nullable', 'string', 'max:100'],
        };
    }
}

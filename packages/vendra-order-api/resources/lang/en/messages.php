<?php

declare(strict_types=1);

return [
    'address_not_found' => 'That delivery address does not belong to you.',
    'cart_not_found' => 'No open cart with that token belongs to you.',
    'delivery_date_unavailable' => 'That delivery date is not available.',
    'delivery_out_of_range' => 'That address is beyond our usual range, so we quote it by hand.',
    'delivery_slot_unavailable' => 'That delivery window is not available.',
    'gateway_unavailable' => 'The payment gateway [:gateway] is not available.',
    'idempotency_key_conflict' => 'This idempotency key was already used with a different checkout payload.',
    'idempotency_key_invalid' => 'Send one idempotency key with 1 to 255 printable ASCII characters, excluding spaces and commas.',
    'out_of_stock' => 'Product [:product] does not have enough stock left.',
    'price_missing' => 'Product [:product] has no price in the requested currency.',
    'review_changed' => 'The review has expired or the order has changed. Review the current prices before ordering.',
    'sellable_unsupported' => 'Items of type [:type] cannot be ordered.',
];

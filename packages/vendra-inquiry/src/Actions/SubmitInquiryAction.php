<?php

declare(strict_types=1);

namespace Misaf\VendraInquiry\Actions;

use Misaf\VendraInquiry\Exceptions\InquiryReplayConflict;
use Misaf\VendraInquiry\Models\Inquiry;
use Misaf\VendraSupport\Tenancy\TenantAwareness;

final class SubmitInquiryAction
{
    /**
     * The message is stored verbatim. The caller validates the fields first.
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public function execute(
        string $name,
        string $email,
        string $message,
        ?string $phone = null,
        ?string $occasion = null,
        ?string $source = null,
        ?string $locale = null,
        ?array $metadata = null,
        ?string $idempotencyKey = null,
    ): Inquiry {
        $attributes = [
            'name' => $name,
            'email' => $email,
            'message' => $message,
            'phone' => $phone,
            'occasion' => $occasion,
            'source' => $source,
            'locale' => $locale,
            'metadata' => $metadata,
        ];

        if ($idempotencyKey === null) {
            return Inquiry::query()->create($attributes);
        }

        $replayKey = hash('sha256', TenantAwareness::currentId().':'.strtolower($idempotencyKey));
        $payloadHash = hash('sha256', json_encode($attributes, JSON_THROW_ON_ERROR));

        // A soft-deleted inquiry still reserves its key. The unique index also protects concurrent inserts.
        $inquiry = Inquiry::withTrashed()->createOrFirst(
            ['replay_key' => $replayKey],
            [...$attributes, 'replay_payload_hash' => $payloadHash],
        );

        if ($inquiry->replay_payload_hash !== $payloadHash) {
            throw new InquiryReplayConflict('This idempotency key was already used for a different inquiry.');
        }

        return $inquiry;
    }
}

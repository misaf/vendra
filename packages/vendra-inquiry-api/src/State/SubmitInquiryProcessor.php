<?php

declare(strict_types=1);

namespace Misaf\VendraInquiryApi\State;

use ApiPlatform\Laravel\ApiResource\ValidationError;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Misaf\VendraInquiry\Actions\SubmitInquiryAction;
use Misaf\VendraInquiry\Exceptions\InquiryReplayConflict;
use Misaf\VendraInquiry\Settings\InquirySettings;
use Misaf\VendraInquiryApi\ApiResource\InquiryResource;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * The source is taken from the request, not the body, so it cannot be spoofed.
 *
 * @implements ProcessorInterface<InquiryResource, void>
 */
final readonly class SubmitInquiryProcessor implements ProcessorInterface
{
    public function __construct(
        private SubmitInquiryAction $submitInquiry,
        private Request $request,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): void
    {
        $this->ensureKnownOccasion($data->occasion);

        try {
            $this->submitInquiry->execute(
                name: $data->name,
                email: $data->email,
                message: $data->message,
                phone: $data->phone,
                occasion: $data->occasion,
                source: 'storefront',
                locale: $data->preferredLocale ?? $this->request->getPreferredLanguage(),
                idempotencyKey: $operation instanceof Post ? $this->idempotencyKey() : null,
            );
        } catch (InquiryReplayConflict $exception) {
            throw new ConflictHttpException($exception->getMessage(), $exception);
        }
    }

    private function idempotencyKey(): ?string
    {
        $keys = $this->request->headers->all('Idempotency-Key');
        if ($keys === []) {
            return null;
        }

        $key = $keys[0] ?? null;
        if (count($keys) !== 1 || ! Str::isUuid($key)) {
            throw new ValidationError(
                message: 'The Idempotency-Key header must contain one UUID.',
                code: 'Idempotency-Key',
                violations: [['propertyPath' => 'Idempotency-Key', 'message' => 'Expected one UUID.']],
            );
        }

        return $key;
    }

    /**
     * Reject an occasion outside the store's list, which a constant rule cannot check.
     */
    private function ensureKnownOccasion(?string $occasion): void
    {
        if ($occasion === null || in_array($occasion, resolve(InquirySettings::class)->occasions, true)) {
            return;
        }

        $message = __('validation.in', ['attribute' => 'occasion']);

        throw new ValidationError(
            message: $message,
            code: 'occasion',
            violations: [['propertyPath' => 'occasion', 'message' => $message]],
        );
    }
}

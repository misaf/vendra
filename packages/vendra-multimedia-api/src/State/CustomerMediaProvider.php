<?php

declare(strict_types=1);

namespace Misaf\VendraMultimediaApi\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Misaf\VendraMultimedia\Models\Multimedia;
use Misaf\VendraMultimediaApi\ApiResource\CustomerMediaResource;

/**
 * @implements ProviderInterface<CustomerMediaResource>
 */
final readonly class CustomerMediaProvider implements ProviderInterface
{
    public function __construct(private CustomerMediaAccess $access) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?CustomerMediaResource
    {
        $customer = $this->access->customer(Auth::user());

        $media = Multimedia::query()
            ->where('uuid', Arr::string($uriVariables, 'id'))
            ->where('model_type', $customer->getMorphClass())
            ->where('model_id', $customer->getKey())
            ->where('collection_name', CustomerMediaAccess::COLLECTION)
            ->where('disk', CustomerMediaAccess::DISK)
            ->first();

        return $media === null ? null : new CustomerMediaResource($media->uuid, $media->mime_type, $media->size);
    }
}

<?php

declare(strict_types=1);

namespace Misaf\VendraMultimediaApi\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use Misaf\VendraMultimediaApi\Http\Requests\UploadCustomerMediaRequest;
use Misaf\VendraMultimediaApi\State\CustomerMediaProvider;
use Misaf\VendraMultimediaApi\State\UploadCustomerMediaProcessor;

#[ApiResource(
    shortName: 'CustomerMedia',
    operations: [
        new Get(
            uriTemplate: '/customer/media/{id}',
            middleware: ['auth:sanctum'],
            provider: CustomerMediaProvider::class,
        ),
        new Post(
            uriTemplate: '/customer/media',
            inputFormats: ['multipart' => ['multipart/form-data']],
            read: false,
            deserialize: false,
            rules: UploadCustomerMediaRequest::class,
            middleware: ['auth:sanctum', 'throttle:10,1'],
            processor: UploadCustomerMediaProcessor::class,
        ),
    ],
)]
final readonly class CustomerMediaResource
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $mimeType,
        public int $bytes,
    ) {}
}

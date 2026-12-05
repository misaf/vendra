<?php

declare(strict_types=1);

namespace Misaf\VendraMultimediaApi\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Misaf\VendraMultimedia\Models\Multimedia;
use Misaf\VendraMultimediaApi\ApiResource\CustomerMediaResource;
use UnexpectedValueException;

/**
 * @implements ProcessorInterface<null, CustomerMediaResource>
 */
final readonly class UploadCustomerMediaProcessor implements ProcessorInterface
{
    public function __construct(private CustomerMediaAccess $access) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CustomerMediaResource
    {
        $request = Arr::get($context, 'request');
        abort_unless($request instanceof Request, 400);
        $customer = $this->access->customer($request->user());
        abort_if(Config::get('filesystems.disks.'.CustomerMediaAccess::DISK.'.visibility') === 'public', 503);

        $file = $request->file('file');

        throw_unless($file instanceof UploadedFile, UnexpectedValueException::class, 'Expected one uploaded image.');

        $name = Str::uuid()->toString();
        $media = $customer->addMedia($file)
            ->usingName($name)
            ->usingFileName($name.'.'.$file->guessExtension())
            ->storingConversionsOnDisk(CustomerMediaAccess::DISK)
            ->toMediaCollection(CustomerMediaAccess::COLLECTION, CustomerMediaAccess::DISK);

        throw_unless($media instanceof Multimedia, UnexpectedValueException::class, 'Expected Vendra multimedia.');

        return new CustomerMediaResource($media->uuid, $media->mime_type, $media->size);
    }
}

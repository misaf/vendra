<?php

declare(strict_types=1);

namespace Misaf\VendraMultimediaApi\State;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Misaf\VendraMultimediaApi\ApiResource\MultimediaResource;
use Throwable;
use UnexpectedValueException;

final class MultimediaResourceFactory
{
    public static function make(Model $media): MultimediaResource
    {
        return self::makeWithAlt($media, []);
    }

    /** @param  array<string, string>  $defaultAlt */
    public static function makeWithAlt(Model $media, array $defaultAlt): MultimediaResource
    {
        $id = $media->getKey();
        $uuid = $media->getAttribute('uuid');
        $name = $media->getAttribute('name');
        $fileName = $media->getAttribute('file_name');
        $collection = $media->getAttribute('collection_name');
        $mimeType = $media->getAttribute('mime_type');
        $bytes = $media->getAttribute('size');
        $generatedConversions = $media->getAttribute('generated_conversions');

        if (is_string($id) && ctype_digit($id)) {
            $id = (int) $id;
        }

        if (is_string($bytes) && ctype_digit($bytes)) {
            $bytes = (int) $bytes;
        }

        throw_if(! is_int($id) || ! is_int($bytes), UnexpectedValueException::class, 'Media identifiers and sizes must be integers.');

        throw_if(! is_string($uuid) || ! is_string($name) || ! is_string($fileName) || ! is_string($collection), UnexpectedValueException::class, 'Media names and identifiers must be strings.');

        throw_if($mimeType !== null && ! is_string($mimeType), UnexpectedValueException::class, 'Media MIME types must be strings or null.');

        $generatedConversions ??= [];

        throw_unless(is_array($generatedConversions), UnexpectedValueException::class, 'Media generated conversions must be an array.');

        $disk = $media->getAttribute('disk');
        $customProperties = $media->getAttribute('custom_properties');
        $responsiveImages = $media->getAttribute('responsive_images');

        if (! is_string($disk)) {
            $disk = '';
        }

        $customProperties ??= [];

        if (! is_array($customProperties)) {
            $customProperties = [];
        }

        $responsiveImages ??= [];

        if (! is_array($responsiveImages)) {
            $responsiveImages = [];
        }

        return new MultimediaResource(
            id: $id,
            uuid: $uuid,
            name: $name,
            fileName: $fileName,
            collection: $collection,
            mimeType: $mimeType,
            bytes: $bytes,
            disk: $disk,
            url: self::safeUrl($media),
            generatedConversions: self::stringKeyed($generatedConversions),
            customProperties: self::stringKeyed($customProperties),
            responsiveImages: self::stringKeyed($responsiveImages),
            imageCandidates: StorefrontImageCandidates::forMedia($media),
            alt: array_replace(
                $defaultAlt,
                array_filter(self::stringKeyed(Arr::wrap(Arr::get($customProperties, 'alt'))), is_string(...)),
            ),
        );
    }

    /**
     * Keep only the string-keyed entries of a JSON column, the shape the resource exposes.
     *
     * @param  array<mixed>  $values
     * @return array<string, mixed>
     */
    private static function stringKeyed(array $values): array
    {
        return array_filter($values, is_string(...), ARRAY_FILTER_USE_KEY);
    }

    private static function safeUrl(Model $media): ?string
    {
        if (! method_exists($media, 'getUrl')) {
            return null;
        }

        try {
            $url = $media->getUrl();

            return is_string($url) ? $url : null;
        } catch (Throwable) {
            return null;
        }
    }
}

<?php

declare(strict_types=1);

namespace Misaf\VendraMultimediaApi\State;

use Illuminate\Database\Eloquent\Model;
use Misaf\VendraMultimedia\Models\Multimedia;
use Misaf\VendraMultimedia\Support\StorefrontImageVariants;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\ResponsiveImages\ResponsiveImage;
use Throwable;

final class StorefrontImageCandidates
{
    /** @return list<array{kind: string, url: string, width: int, height: int}> */
    public static function forMedia(Model $media): array
    {
        if (! PublicMultimedia::isPublic($media)) {
            return [];
        }

        if ($media instanceof PublicMultimedia) {
            $media = (new Multimedia)->newFromBuilder($media->getAttributes());
        }

        if (! $media instanceof Media) {
            return [];
        }

        $conversionsDisk = $media->getAttribute('conversions_disk');

        if (! is_string($conversionsDisk) || ! PublicMultimedia::isPublicDisk($conversionsDisk)) {
            return [];
        }

        $candidates = [];

        foreach ([StorefrontImageVariants::CATEGORY_SQUARE, StorefrontImageVariants::COUNTER_DISPLAY] as $kind) {
            if (! $media->hasGeneratedConversion($kind)) {
                continue;
            }

            foreach ($media->responsiveImages($kind)->files as $image) {
                if (! $image instanceof ResponsiveImage || $image->width() < 1 || $image->height() < 1) {
                    continue;
                }

                try {
                    $url = $image->url();
                } catch (Throwable) {
                    continue;
                }

                $candidates[] = ['kind' => $kind, 'url' => $url, 'width' => $image->width(), 'height' => $image->height()];
            }
        }

        return $candidates;
    }
}

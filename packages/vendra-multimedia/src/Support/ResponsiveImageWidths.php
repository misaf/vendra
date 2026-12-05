<?php

declare(strict_types=1);

namespace Misaf\VendraMultimedia\Support;

use Illuminate\Support\Collection;
use Spatie\MediaLibrary\ResponsiveImages\WidthCalculator\WidthCalculator;
use Spatie\MediaLibrary\Support\ImageFactory;

final readonly class ResponsiveImageWidths implements WidthCalculator
{
    /** @param  list<int>  $widths */
    public function __construct(private array $widths) {}

    /** @return Collection<int, int> */
    public function calculateWidthsFromFile(string $imagePath): Collection
    {
        $width = ImageFactory::load($imagePath)->getWidth();

        return $this->widthsUpTo($width);
    }

    /** @return Collection<int, int> */
    public function calculateWidths(int $fileSize, int $width, int $height): Collection
    {
        return $this->widthsUpTo($width);
    }

    /** @return Collection<int, int> */
    private function widthsUpTo(int $width): Collection
    {
        return collect($this->widths)->filter(static fn (int $target): bool => $target <= $width)->values();
    }
}

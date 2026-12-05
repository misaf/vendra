<?php

declare(strict_types=1);

namespace Misaf\VendraSupport\Filament\Tables\Columns;

final class IsDefaultIconColumn extends BooleanIconColumn
{
    public static function getDefaultName(): string
    {
        return 'is_default';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('vendra-support::attributes.is_default'));
    }
}

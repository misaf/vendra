<?php

declare(strict_types=1);

namespace Misaf\VendraSupport\Filament\Tables\Columns;

final class IsActiveIconColumn extends BooleanIconColumn
{
    public static function getDefaultName(): string
    {
        return 'active';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('vendra-support::attributes.active'));
    }
}

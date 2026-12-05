<?php

declare(strict_types=1);

namespace Misaf\VendraSupport\Filament\Infolists\Components;

final class IsDefaultEntry extends BooleanIconEntry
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

<?php

declare(strict_types=1);

namespace Misaf\VendraSupport\Filament\Infolists\Components;

final class IsActiveEntry extends BooleanIconEntry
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

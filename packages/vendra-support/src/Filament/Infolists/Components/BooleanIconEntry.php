<?php

declare(strict_types=1);

namespace Misaf\VendraSupport\Filament\Infolists\Components;

use Filament\Infolists\Components\IconEntry;

class BooleanIconEntry extends IconEntry
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->boolean();
    }
}

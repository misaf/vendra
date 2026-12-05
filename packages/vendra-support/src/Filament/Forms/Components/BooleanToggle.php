<?php

declare(strict_types=1);

namespace Misaf\VendraSupport\Filament\Forms\Components;

use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;

class BooleanToggle extends Toggle
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->onIcon(Heroicon::Bolt);
    }
}

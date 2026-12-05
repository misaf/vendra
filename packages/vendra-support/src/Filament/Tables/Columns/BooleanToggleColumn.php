<?php

declare(strict_types=1);

namespace Misaf\VendraSupport\Filament\Tables\Columns;

use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ToggleColumn;

class BooleanToggleColumn extends ToggleColumn
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->onIcon(Heroicon::Bolt);
    }
}

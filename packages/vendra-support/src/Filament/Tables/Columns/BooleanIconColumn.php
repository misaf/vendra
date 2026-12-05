<?php

declare(strict_types=1);

namespace Misaf\VendraSupport\Filament\Tables\Columns;

use Filament\Tables\Columns\IconColumn;

class BooleanIconColumn extends IconColumn
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->boolean();
    }
}

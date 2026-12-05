<?php

declare(strict_types=1);

namespace Misaf\VendraSupport\Filament\Forms\Components;

use Livewire\Component as Livewire;

final class IsActiveToggle extends BooleanToggle
{
    public static function getDefaultName(): string
    {
        return 'active';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('vendra-support::attributes.active'))
            ->live()
            ->afterStateUpdated(fn (IsActiveToggle $component, Livewire $livewire) => $livewire->validateOnly($component->getStatePath()))
            ->required()
            ->columnSpanFull();
    }
}

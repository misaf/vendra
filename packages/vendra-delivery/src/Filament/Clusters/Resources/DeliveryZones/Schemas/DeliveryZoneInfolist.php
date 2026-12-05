<?php

declare(strict_types=1);

namespace Misaf\VendraDelivery\Filament\Clusters\Resources\DeliveryZones\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Misaf\VendraSupport\Filament\Infolists\Components\BooleanIconEntry;
use Misaf\VendraSupport\Filament\Infolists\Components\CreatedAtEntry;
use Misaf\VendraSupport\Filament\Infolists\Components\DescriptionEntry;
use Misaf\VendraSupport\Filament\Infolists\Components\IsActiveEntry;
use Misaf\VendraSupport\Filament\Infolists\Components\NameEntry;
use Misaf\VendraSupport\Filament\Infolists\Components\UpdatedAtEntry;

final class DeliveryZoneInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                NameEntry::make(),
                DescriptionEntry::make()
                    ->placeholder('—')
                    ->columnSpan(1),
                TextEntry::make('origin_latitude')
                    ->label(__('vendra-delivery::attributes.origin_latitude')),
                TextEntry::make('origin_longitude')
                    ->label(__('vendra-delivery::attributes.origin_longitude')),
                TextEntry::make('max_distance_km')
                    ->label(__('vendra-delivery::attributes.max_distance_km'))
                    ->placeholder('—'),
                TextEntry::make('fee_amount')
                    ->label(__('vendra-delivery::attributes.fee_amount')),
                BooleanIconEntry::make('requires_quote')
                    ->label(__('vendra-delivery::attributes.requires_quote')),
                IsActiveEntry::make(),
                CreatedAtEntry::make(),
                UpdatedAtEntry::make(),
            ])
            ->columns(2);
    }
}

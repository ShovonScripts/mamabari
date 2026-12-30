<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShippingZones\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShippingZoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Delivery zone')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->required()->maxLength(120),
                        Toggle::make('is_default')->label('Default fallback zone (UK Mainland)'),
                        Toggle::make('is_active')->label('Active')->default(true),
                    ]),
                Section::make('Postcode prefixes')
                    ->schema([
                        Repeater::make('postcodes')
                            ->relationship()
                            ->simple(
                                TextInput::make('postcode_prefix')
                                    ->label('Outward prefix (e.g. BT, IV, HS)')
                                    ->required()
                                    ->maxLength(12),
                            ),
                    ]),
                Section::make('Delivery methods')
                    ->schema([
                        Repeater::make('methods')
                            ->relationship()
                            ->columns(3)
                            ->schema([
                                TextInput::make('name')->required()->maxLength(120),
                                TextInput::make('carrier_name')->maxLength(120),
                                TextInput::make('free_shipping_threshold_pence')
                                    ->label('Free delivery over (£)')
                                    ->prefix('£')
                                    ->numeric()
                                    ->step('0.01')
                                    ->minValue(0)
                                    ->nullable()
                                    ->formatStateUsing(fn (mixed $state): ?string => filled($state) ? number_format(((float) $state) / 100, 2, '.', '') : null)
                                    ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) round(((float) $state) * 100) : null),
                                TextInput::make('estimated_min_days')->numeric()->default(3)->required(),
                                TextInput::make('estimated_max_days')->numeric()->default(5)->required(),
                                Toggle::make('is_active')->default(true),
                                Repeater::make('rates')
                                    ->relationship()
                                    ->columnSpanFull()
                                    ->columns(4)
                                    ->schema([
                                        Select::make('type')
                                            ->options([
                                                'flat' => 'Flat rate',
                                                'weight' => 'By weight (g)',
                                                'subtotal' => 'By subtotal (pence)',
                                            ])
                                            ->default('flat')
                                            ->required(),
                                        TextInput::make('min_value')->numeric()->default(0)->required(),
                                        TextInput::make('max_value')->numeric()->nullable(),
                                        TextInput::make('price_pence')
                                            ->label('Price (£)')
                                            ->prefix('£')
                                            ->numeric()
                                            ->step('0.01')
                                            ->minValue(0)
                                            ->required()
                                            ->formatStateUsing(fn (mixed $state): string => filled($state) ? number_format(((float) $state) / 100, 2, '.', '') : '')
                                            ->dehydrateStateUsing(fn (mixed $state): int => (int) round(((float) ($state ?? 0)) * 100)),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}

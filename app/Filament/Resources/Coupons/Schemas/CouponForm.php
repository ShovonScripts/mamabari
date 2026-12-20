<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons\Schemas;

use App\Enums\CouponType;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Voucher details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->required()
                            ->maxLength(64)
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state): string => strtoupper(trim($state ?? ''))),
                        Select::make('type')
                            ->options(collect(CouponType::cases())->mapWithKeys(fn (CouponType $t) => [$t->value => $t->label()]))
                            ->default(CouponType::Percentage->value)
                            ->required(),
                        TextInput::make('value')
                            ->label('Value (basis points for %, e.g. 1000 = 10%, or pence for fixed)')
                            ->numeric()
                            ->minValue(0)
                            ->default(1000)
                            ->required(),
                        TextInput::make('min_subtotal_pence')
                            ->label('Minimum spend (pence, optional)')
                            ->numeric()
                            ->minValue(0)
                            ->nullable(),
                        TextInput::make('max_discount_pence')
                            ->label('Maximum discount cap (pence, optional)')
                            ->numeric()
                            ->minValue(0)
                            ->nullable(),
                        Select::make('applies_to')
                            ->options([
                                'all' => 'All products',
                                'categories' => 'Selected categories',
                                'products' => 'Selected products',
                            ])
                            ->default('all')
                            ->required(),
                        Select::make('categories')
                            ->relationship('categories', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload(),
                        Select::make('products')
                            ->relationship('products', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload(),
                    ]),
                Section::make('Limits & schedule')
                    ->columns(2)
                    ->schema([
                        TextInput::make('usage_limit')
                            ->label('Total usage limit')
                            ->numeric()
                            ->minValue(1)
                            ->nullable(),
                        TextInput::make('usage_limit_per_user')
                            ->label('Limit per customer')
                            ->numeric()
                            ->minValue(1)
                            ->nullable(),
                        DateTimePicker::make('starts_at'),
                        DateTimePicker::make('expires_at'),
                        Toggle::make('first_order_only')
                            ->label('First order only')
                            ->default(false),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ]),
            ]);
    }
}

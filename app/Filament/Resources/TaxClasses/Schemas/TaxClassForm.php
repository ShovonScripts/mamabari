<?php

declare(strict_types=1);

namespace App\Filament\Resources\TaxClasses\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class TaxClassForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Tax class')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($set, ?string $state) => $set('slug', Str::slug($state ?? ''))),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(120)
                            ->unique(ignoreRecord: true),
                    ]),
                Section::make('Tax rates')
                    ->schema([
                        Repeater::make('rates')
                            ->relationship()
                            ->columns(3)
                            ->schema([
                                TextInput::make('country_code')
                                    ->label('Country (ISO 2)')
                                    ->default('GB')
                                    ->maxLength(2)
                                    ->required(),
                                TextInput::make('rate_bps')
                                    ->label('Rate (basis points, e.g. 2000 = 20%)')
                                    ->numeric()
                                    ->default(2000)
                                    ->required(),
                                Toggle::make('is_active')
                                    ->label('Active')
                                    ->default(true),
                            ]),
                    ]),
            ]);
    }
}

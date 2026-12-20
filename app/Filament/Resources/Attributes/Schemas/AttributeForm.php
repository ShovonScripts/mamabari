<?php

declare(strict_types=1);

namespace App\Filament\Resources\Attributes\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class AttributeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Attribute details')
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
                        Select::make('type')
                            ->options([
                                'select' => 'Select (predefined values)',
                                'text' => 'Free text',
                                'number' => 'Number',
                                'boolean' => 'Yes / No',
                            ])
                            ->default('select')
                            ->required(),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),
                        Toggle::make('is_filterable')
                            ->label('Show in storefront filters')
                            ->default(true),
                        Toggle::make('is_variant_defining')
                            ->label('Used for product variants (e.g. Size, Colour)')
                            ->default(false),
                    ]),
            ]);
    }
}

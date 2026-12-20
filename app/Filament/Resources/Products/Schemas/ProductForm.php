<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Vendor;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Product')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('General')
                            ->columns(2)
                            ->schema([
                                TextInput::make('name')
                                    ->required()
                                    ->maxLength(191)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn ($set, ?string $state) => $set('slug', Str::slug($state ?? ''))),
                                TextInput::make('slug')
                                    ->required()
                                    ->maxLength(191)
                                    ->unique(ignoreRecord: true),
                                Select::make('vendor_id')
                                    ->label('Vendor')
                                    ->relationship('vendor', 'name')
                                    ->default(fn () => Vendor::query()->where('is_platform', true)->value('id'))
                                    ->required()
                                    ->searchable()
                                    ->preload(),
                                Select::make('category_id')
                                    ->label('Primary category')
                                    ->relationship('category', 'name')
                                    ->required()
                                    ->searchable()
                                    ->preload(),
                                Select::make('categories')
                                    ->label('Additional categories')
                                    ->relationship('categories', 'name')
                                    ->multiple()
                                    ->searchable()
                                    ->preload(),
                                Select::make('type')
                                    ->options(collect(ProductType::cases())->mapWithKeys(fn (ProductType $t) => [$t->value => $t->label()]))
                                    ->default(ProductType::Simple->value)
                                    ->required(),
                                TextInput::make('brand')
                                    ->maxLength(120),
                                Select::make('status')
                                    ->options(collect(ProductStatus::cases())->mapWithKeys(fn (ProductStatus $s) => [$s->value => $s->label()]))
                                    ->default(ProductStatus::Draft->value)
                                    ->required(),
                                Toggle::make('is_featured')
                                    ->label('Featured on storefront')
                                    ->default(false),
                                DateTimePicker::make('published_at')
                                    ->label('Publish date'),
                                Textarea::make('short_description')
                                    ->rows(2)
                                    ->columnSpanFull(),
                                RichEditor::make('description')
                                    ->columnSpanFull(),
                            ]),
                        Tab::make('Pricing & Tax')
                            ->columns(2)
                            ->schema([
                                TextInput::make('base_price_pence')
                                    ->label('Price (in pence, e.g. 2499 = £24.99)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->required(),
                                TextInput::make('compare_at_price_pence')
                                    ->label('Compare-at price (in pence, optional)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->nullable(),
                                Select::make('tax_class_id')
                                    ->label('Tax class')
                                    ->relationship('taxClass', 'name')
                                    ->required()
                                    ->preload(),
                            ]),
                        Tab::make('Inventory & Shipping')
                            ->columns(2)
                            ->schema([
                                TextInput::make('sku')
                                    ->label('SKU (for simple products)')
                                    ->maxLength(100)
                                    ->unique(ignoreRecord: true),
                                Toggle::make('track_inventory')
                                    ->label('Track stock levels')
                                    ->default(true),
                                TextInput::make('stock_quantity')
                                    ->numeric()
                                    ->default(0),
                                TextInput::make('low_stock_threshold')
                                    ->numeric()
                                    ->default(5),
                                TextInput::make('weight_grams')
                                    ->label('Weight (grams)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0),
                                Select::make('size_guide_id')
                                    ->label('Size guide')
                                    ->relationship('sizeGuide', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->nullable(),
                            ]),
                        Tab::make('SEO & Related')
                            ->columns(2)
                            ->schema([
                                TextInput::make('meta_title')
                                    ->maxLength(191)
                                    ->columnSpanFull(),
                                Textarea::make('meta_description')
                                    ->maxLength(320)
                                    ->rows(2)
                                    ->columnSpanFull(),
                                Select::make('relatedProducts')
                                    ->label('Related products')
                                    ->relationship('relatedProducts', 'name')
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}

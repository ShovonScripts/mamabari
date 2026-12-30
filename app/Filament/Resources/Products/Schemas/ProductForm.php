<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\UkAllergen;
use App\Models\Vendor;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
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
                                Select::make('brand_id')
                                    ->label('Brand')
                                    ->relationship('brandRecord', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->nullable(),
                                TextInput::make('brand')
                                    ->label('Brand (Legacy Text)')
                                    ->helperText('Kept for backward compatibility with existing products.')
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
                                    ->label('Selling Price (£)')
                                    ->prefix('£')
                                    ->helperText('Stored safely as integer pence internally (e.g. 24.99 = 2499p).')
                                    ->numeric()
                                    ->step('0.01')
                                    ->minValue(0)
                                    ->required()
                                    ->formatStateUsing(fn (mixed $state): string => filled($state) ? number_format(((float) $state) / 100, 2, '.', '') : '')
                                    ->dehydrateStateUsing(fn (mixed $state): int => (int) round(((float) ($state ?? 0)) * 100)),
                                TextInput::make('compare_at_price_pence')
                                    ->label('Original / Compare-at Price (£, optional)')
                                    ->prefix('£')
                                    ->helperText('Set higher than selling price to display a Sale badge.')
                                    ->numeric()
                                    ->step('0.01')
                                    ->minValue(0)
                                    ->nullable()
                                    ->formatStateUsing(fn (mixed $state): ?string => filled($state) ? number_format(((float) $state) / 100, 2, '.', '') : null)
                                    ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) round(((float) $state) * 100) : null),
                                Select::make('tax_class_id')
                                    ->label('Tax class')
                                    ->relationship('taxClass', 'name')
                                    ->required()
                                    ->preload(),
                                TextInput::make('cost_price_pence')
                                    ->label('Unit Cost Price (£, optional)')
                                    ->prefix('£')
                                    ->helperText('Used only for estimated gross profit reporting. Never shown to customers.')
                                    ->numeric()
                                    ->step('0.01')
                                    ->minValue(0)
                                    ->nullable()
                                    ->formatStateUsing(fn (mixed $state): ?string => filled($state) ? number_format(((float) $state) / 100, 2, '.', '') : null)
                                    ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) round(((float) $state) * 100) : null),
                            ]),
                        Tab::make('Images & Gallery')
                            ->schema([
                                FileUpload::make('gallery_uploads')
                                    ->label('Add Product Photos (JPEG, PNG or WebP — max 5 MB each)')
                                    ->helperText('First image becomes the Main Image. Uploaded photos are automatically converted to WebP (thumb, card, large). On existing products, manage, reorder, promote to Main, or delete saved images in the "Product Images & Gallery" table below.')
                                    ->image()
                                    ->multiple()
                                    ->reorderable()
                                    ->disk('public')
                                    ->directory('tmp-product-uploads')
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->maxSize(5120)
                                    ->dehydrated(false),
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
                        Tab::make('Food & UK Compliance')
                            ->columns(2)
                            ->schema([
                                Toggle::make('is_food_product')
                                    ->label('Food / Grocery / Pantry Product')
                                    ->helperText('Enables UK food compliance tracking (ingredients, 14 allergens, origin, and batch expiry).')
                                    ->default(false)
                                    ->columnSpanFull(),
                                TextInput::make('net_weight')
                                    ->label('Net Weight (e.g. 250g, 500ml)')
                                    ->maxLength(64),
                                TextInput::make('country_of_origin')
                                    ->label('Country of Origin (e.g. Bangladesh)')
                                    ->maxLength(120),
                                TextInput::make('manufacturer')
                                    ->label('Manufacturer / Packer')
                                    ->maxLength(191)
                                    ->columnSpanFull(),
                                Textarea::make('ingredients')
                                    ->label('Ingredients List')
                                    ->rows(3)
                                    ->columnSpanFull(),
                                Textarea::make('storage_instructions')
                                    ->label('Storage Instructions')
                                    ->rows(2),
                                Textarea::make('preparation_instructions')
                                    ->label('Preparation / Usage Instructions')
                                    ->rows(2),
                                Textarea::make('nutritional_info')
                                    ->label('Nutritional Information (per 100g / serving)')
                                    ->rows(3)
                                    ->columnSpanFull(),
                                Select::make('allergens.contains')
                                    ->label('Allergens: CONTAINS')
                                    ->options(UkAllergen::options())
                                    ->multiple()
                                    ->searchable()
                                    ->helperText('Select any of the 14 UK regulated allergens present in this product.'),
                                Select::make('allergens.may_contain')
                                    ->label('Allergens: MAY CONTAIN (Cross-contamination)')
                                    ->options(UkAllergen::options())
                                    ->multiple()
                                    ->searchable(),
                                Select::make('allergens.free')
                                    ->label('Allergens: VERIFIED FREE FROM')
                                    ->options(UkAllergen::options())
                                    ->multiple()
                                    ->searchable()
                                    ->helperText('Only select allergens verified free by supplier specification. Never assume allergen-free.')
                                    ->columnSpanFull(),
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

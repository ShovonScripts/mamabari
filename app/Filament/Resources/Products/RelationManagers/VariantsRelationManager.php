<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\Attribute;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\VariantGeneratorService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('sku')
                    ->required()
                    ->maxLength(100),
                TextInput::make('price_pence')
                    ->label('Override price (£, optional)')
                    ->prefix('£')
                    ->helperText('Leave blank to use the product base price.')
                    ->numeric()
                    ->step('0.01')
                    ->minValue(0)
                    ->nullable()
                    ->formatStateUsing(fn (mixed $state): ?string => filled($state) ? number_format(((float) $state) / 100, 2, '.', '') : null)
                    ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) round(((float) $state) * 100) : null),
                TextInput::make('stock_quantity')
                    ->numeric()
                    ->default(0)
                    ->required(),
                Toggle::make('is_active')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->recordTitleAttribute('sku')
            ->columns([
                TextColumn::make('sku')->searchable(),
                TextColumn::make('variant_label')
                    ->label('Options')
                    ->getStateUsing(fn (ProductVariant $record): string => $record->label() ?: '—'),
                TextColumn::make('price_pence')
                    ->label('Price')
                    ->getStateUsing(function (ProductVariant $record): string {
                        /** @var Product $product */
                        $product = $this->getOwnerRecord();

                        return Money::ofPence($record->effectivePricePence($product->base_price_pence))->format();
                    }),
                TextColumn::make('stock_quantity')->label('Stock'),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->headerActions([
                Action::make('generateVariants')
                    ->label('Generate variants')
                    ->schema(function (): array {
                        $attributes = Attribute::query()
                            ->where('is_variant_defining', true)
                            ->with('values')
                            ->get();

                        $fields = [];

                        foreach ($attributes as $attribute) {
                            $fields[] = Select::make("attr_{$attribute->id}")
                                ->label($attribute->name)
                                ->multiple()
                                ->options($attribute->values->pluck('value', 'id')->all());
                        }

                        $fields[] = TextInput::make('default_stock')
                            ->label('Initial stock per variant')
                            ->numeric()
                            ->default(10)
                            ->required();

                        return $fields;
                    })
                    ->action(function (array $data, VariantGeneratorService $generator): void {
                        /** @var Product $product */
                        $product = $this->getOwnerRecord();
                        $groups = [];

                        foreach ($data as $key => $value) {
                            if (str_starts_with((string) $key, 'attr_') && is_array($value) && $value !== []) {
                                $groups[] = array_map('intval', $value);
                            }
                        }

                        $count = $generator->generate($product, $groups, (int) ($data['default_stock'] ?? 10));

                        Notification::make()
                            ->title("{$count} variant(s) generated")
                            ->success()
                            ->send();
                    }),
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

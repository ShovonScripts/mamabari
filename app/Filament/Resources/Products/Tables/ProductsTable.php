<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Tables;

use App\Enums\InventoryMovementReason;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Services\InventoryService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['category', 'media']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('')
                    ->getStateUsing(fn (Product $record): ?string => $record->getFirstMediaUrl('gallery', 'thumb') ?: null)
                    ->square()
                    ->imageSize(46),
                TextColumn::make('name')
                    ->label('Product')
                    ->searchable()
                    ->sortable()
                    ->limit(36)
                    ->description(function (Product $record): string {
                        $sku = $record->sku ? "SKU: {$record->sku}" : 'Variable product';

                        return "{$sku} · ".ucfirst($record->type->value);
                    }),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('base_price_pence')
                    ->label('Price & Offer')
                    ->formatStateUsing(fn (int $state): string => Money::ofPence($state)->format())
                    ->description(function (Product $record): ?string {
                        if ($record->compare_at_price_pence !== null && $record->compare_at_price_pence > $record->base_price_pence) {
                            $pct = (int) round((($record->compare_at_price_pence - $record->base_price_pence) / $record->compare_at_price_pence) * 100);
                            $was = Money::ofPence($record->compare_at_price_pence)->format();

                            return "Was {$was} · -{$pct}% Offer";
                        }

                        return null;
                    })
                    ->sortable(),
                TextColumn::make('stock_quantity')
                    ->label('Stock')
                    ->badge()
                    ->formatStateUsing(function (Product $record): string {
                        if (! $record->track_inventory) {
                            return 'Untracked';
                        }

                        if ($record->stock_quantity <= 0) {
                            return 'Out of stock (0)';
                        }

                        if ($record->stock_quantity <= $record->low_stock_threshold) {
                            return "Low ({$record->stock_quantity})";
                        }

                        return "In stock ({$record->stock_quantity})";
                    })
                    ->color(function (Product $record): string {
                        if (! $record->track_inventory) {
                            return 'gray';
                        }

                        if ($record->stock_quantity <= 0) {
                            return 'danger';
                        }

                        if ($record->stock_quantity <= $record->low_stock_threshold) {
                            return 'warning';
                        }

                        return 'success';
                    })
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (ProductStatus $state): string => $state->label())
                    ->color(fn (ProductStatus $state): string => match ($state) {
                        ProductStatus::Active => 'success',
                        ProductStatus::Draft => 'warning',
                        ProductStatus::Archived => 'gray',
                    }),
                ToggleColumn::make('is_featured')
                    ->label('Featured')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ProductStatus::cases())->mapWithKeys(fn (ProductStatus $s) => [$s->value => $s->label()])),
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('type')
                    ->label('Product Type')
                    ->options(collect(ProductType::cases())->mapWithKeys(fn (ProductType $t) => [$t->value => ucfirst($t->value)])),
                TernaryFilter::make('is_featured')->label('Featured'),
                Filter::make('on_offer')
                    ->label('On Offer / Sale')
                    ->query(fn (Builder $query): Builder => $query
                        ->whereNotNull('compare_at_price_pence')
                        ->whereColumn('compare_at_price_pence', '>', 'base_price_pence')),
                SelectFilter::make('stock_status')
                    ->label('Stock Status')
                    ->options([
                        'in_stock' => 'In Stock',
                        'low_stock' => 'Low Stock',
                        'out_of_stock' => 'Out of Stock',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'in_stock' => $query->where('track_inventory', true)->whereColumn('stock_quantity', '>', 'low_stock_threshold'),
                            'low_stock' => $query->where('track_inventory', true)->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'low_stock_threshold'),
                            'out_of_stock' => $query->where('track_inventory', true)->where('stock_quantity', '<=', 0),
                            default => $query,
                        };
                    }),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('adjustStock')
                        ->label('Adjust Stock')
                        ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
                        ->color('primary')
                        ->visible(fn (Product $record): bool => $record->track_inventory)
                        ->modalHeading(fn (Product $record): string => "Adjust Stock: {$record->name}")
                        ->modalDescription(fn (Product $record): string => "Current stock: {$record->stock_quantity} units (low-stock alert at {$record->low_stock_threshold}).")
                        ->schema([
                            TextInput::make('quantity_change')
                                ->label('Quantity Change')
                                ->helperText('Use positive to add stock (e.g. 20) or negative to subtract (e.g. -3).')
                                ->numeric()
                                ->required()
                                ->notIn([0]),
                            Select::make('reason')
                                ->label('Reason')
                                ->options([
                                    InventoryMovementReason::Restock->value => InventoryMovementReason::Restock->label(),
                                    InventoryMovementReason::Adjustment->value => InventoryMovementReason::Adjustment->label(),
                                    InventoryMovementReason::Return->value => InventoryMovementReason::Return->label(),
                                ])
                                ->default(InventoryMovementReason::Restock->value)
                                ->required(),
                            TextInput::make('note')
                                ->label('Audit Note')
                                ->placeholder('e.g. Supplier delivery #402')
                                ->maxLength(255),
                        ])
                        ->action(function (Product $record, array $data): void {
                            $delta = (int) $data['quantity_change'];
                            $reason = InventoryMovementReason::from((string) $data['reason']);

                            try {
                                app(InventoryService::class)->adjust(
                                    product: $record,
                                    variant: null,
                                    quantityChange: $delta,
                                    reason: $reason,
                                    note: isset($data['note']) ? (string) $data['note'] : null,
                                    user: auth()->user(),
                                );

                                $freshQty = $record->fresh()->stock_quantity ?? $record->stock_quantity;
                                Notification::make()
                                    ->title('Stock updated')
                                    ->body("New stock level for {$record->name}: {$freshQty} units.")
                                    ->success()
                                    ->send();
                            } catch (InsufficientStockException $e) {
                                Notification::make()
                                    ->title('Cannot adjust stock')
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),
                    Action::make('setOffer')
                        ->label('Set / Clear Offer')
                        ->icon(Heroicon::OutlinedTag)
                        ->color('warning')
                        ->modalHeading(fn (Product $record): string => "Offer Pricing: {$record->name}")
                        ->modalDescription('Leave Original Price blank to remove any active offer discount.')
                        ->fillForm(fn (Product $record): array => [
                            'sale_price_gbp' => number_format($record->base_price_pence / 100, 2, '.', ''),
                            'original_price_gbp' => $record->compare_at_price_pence !== null
                                ? number_format($record->compare_at_price_pence / 100, 2, '.', '')
                                : null,
                        ])
                        ->schema([
                            TextInput::make('sale_price_gbp')
                                ->label('Selling / Offer Price (£)')
                                ->numeric()
                                ->prefix('£')
                                ->required()
                                ->minValue(0.01),
                            TextInput::make('original_price_gbp')
                                ->label('Original / Was Price (£)')
                                ->helperText('Must be higher than the selling price to show an Offer badge.')
                                ->numeric()
                                ->prefix('£')
                                ->nullable()
                                ->minValue(0.01),
                        ])
                        ->action(function (Product $record, array $data): void {
                            $salePence = (int) round(((float) $data['sale_price_gbp']) * 100);
                            $comparePence = filled($data['original_price_gbp'] ?? null)
                                ? (int) round(((float) $data['original_price_gbp']) * 100)
                                : null;

                            if ($comparePence !== null && $comparePence <= $salePence) {
                                $comparePence = null;
                            }

                            $record->update([
                                'base_price_pence' => $salePence,
                                'compare_at_price_pence' => $comparePence,
                            ]);

                            Notification::make()
                                ->title($comparePence !== null ? 'Offer price applied' : 'Price updated (offer cleared)')
                                ->success()
                                ->send();
                        }),
                    Action::make('duplicate')
                        ->label('Duplicate as Draft')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->action(function (Product $record): void {
                            $copy = $record->replicate(['slug', 'sku', 'rating_average', 'rating_count']);
                            $copy->name = "{$record->name} (Copy)";
                            $copy->sku = $record->sku ? "{$record->sku}-COPY" : null;
                            $copy->status = ProductStatus::Draft;
                            $copy->published_at = null;
                            $copy->is_featured = false;
                            $copy->save();

                            Notification::make()
                                ->title('Product duplicated')
                                ->body("Created draft: {$copy->name}")
                                ->success()
                                ->send();
                        }),
                    Action::make('viewStorefront')
                        ->label('View on Storefront')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Product $record): string => "/product/{$record->slug}", shouldOpenInNewTab: true),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')
                        ->label('Publish selected')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->action(function (Collection $records): void {
                            $records->each(function (Model $record): void {
                                if ($record instanceof Product) {
                                    $record->update([
                                        'status' => ProductStatus::Active,
                                        'published_at' => $record->published_at ?? now(),
                                    ]);
                                }
                            });
                        }),
                    BulkAction::make('markFeatured')
                        ->label('Mark as Featured')
                        ->icon(Heroicon::OutlinedStar)
                        ->color('warning')
                        ->action(function (Collection $records): void {
                            $records->each(function (Model $record): void {
                                if ($record instanceof Product) {
                                    $record->update(['is_featured' => true]);
                                }
                            });
                        }),
                    BulkAction::make('unmarkFeatured')
                        ->label('Remove Featured')
                        ->icon(Heroicon::OutlinedStar)
                        ->color('gray')
                        ->action(function (Collection $records): void {
                            $records->each(function (Model $record): void {
                                if ($record instanceof Product) {
                                    $record->update(['is_featured' => false]);
                                }
                            });
                        }),
                    BulkAction::make('archive')
                        ->label('Archive selected')
                        ->icon(Heroicon::OutlinedArchiveBox)
                        ->action(function (Collection $records): void {
                            $records->each(function (Model $record): void {
                                if ($record instanceof Product) {
                                    $record->update([
                                        'status' => ProductStatus::Archived,
                                    ]);
                                }
                            });
                        }),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}

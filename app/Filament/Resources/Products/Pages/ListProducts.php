<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Pages;

use App\Enums\ProductStatus;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('inventoryLog')
                ->label('Stock Log')
                ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
                ->color('gray')
                ->url('/admin/inventory-movements'),
            CreateAction::make()
                ->label('Add Product')
                ->icon(Heroicon::OutlinedPlus),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')
                ->badge(fn (): int => Product::query()->count()),

            'active' => Tab::make('Active')
                ->badge(fn (): int => Product::query()->where('status', ProductStatus::Active->value)->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', ProductStatus::Active->value)),

            'featured' => Tab::make('Featured')
                ->badge(fn (): int => Product::query()->where('is_featured', true)->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_featured', true)),

            'on_offer' => Tab::make('On Offer')
                ->badge(fn (): int => Product::query()
                    ->whereNotNull('compare_at_price_pence')
                    ->whereColumn('compare_at_price_pence', '>', 'base_price_pence')
                    ->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereNotNull('compare_at_price_pence')
                    ->whereColumn('compare_at_price_pence', '>', 'base_price_pence')),

            'low_stock' => Tab::make('Low Stock')
                ->badge(fn (): int => Product::query()
                    ->where('track_inventory', true)
                    ->where('stock_quantity', '>', 0)
                    ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                    ->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('track_inventory', true)
                    ->where('stock_quantity', '>', 0)
                    ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')),

            'out_of_stock' => Tab::make('Out of Stock')
                ->badge(fn (): int => Product::query()
                    ->where('track_inventory', true)
                    ->where('stock_quantity', '<=', 0)
                    ->count())
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('track_inventory', true)
                    ->where('stock_quantity', '<=', 0)),

            'drafts' => Tab::make('Drafts')
                ->badge(fn (): int => Product::query()->where('status', ProductStatus::Draft->value)->count())
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', ProductStatus::Draft->value)),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\InventoryMovements\Tables;

use App\Enums\InventoryMovementReason;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InventoryMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product.name')->searchable()->limit(35),
                TextColumn::make('variant.sku')->label('Variant SKU')->placeholder('—'),
                TextColumn::make('quantity_change')
                    ->label('Change')
                    ->badge()
                    ->color(fn (int $state): string => $state >= 0 ? 'success' : 'danger'),
                TextColumn::make('reason')
                    ->badge()
                    ->formatStateUsing(fn (InventoryMovementReason $state): string => $state->label()),
                TextColumn::make('note')->limit(40),
                TextColumn::make('created_at')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('reason')
                    ->options(collect(InventoryMovementReason::cases())->mapWithKeys(fn (InventoryMovementReason $r) => [$r->value => $r->label()])),
            ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons\Tables;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->searchable()->sortable()->copyable(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (CouponType $state): string => $state->label()),
                TextColumn::make('value')
                    ->label('Discount')
                    ->formatStateUsing(function (int $state, Coupon $record): string {
                        return match ($record->type) {
                            CouponType::Percentage => ($state / 100).'%',
                            CouponType::Fixed => Money::ofPence($state)->format(),
                            CouponType::FreeShipping => 'Free delivery',
                        };
                    }),
                TextColumn::make('used_count')->label('Used')->sortable(),
                TextColumn::make('expires_at')->dateTime('d/m/Y H:i')->placeholder('No expiry'),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

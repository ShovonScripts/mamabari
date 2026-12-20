<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons\Tables;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold')
                    ->description(function (Coupon $record): string {
                        $scope = match ($record->applies_to) {
                            'categories' => 'Selected categories',
                            'products' => 'Selected products',
                            default => 'All products',
                        };

                        return $record->first_order_only ? "{$scope} · First order only" : $scope;
                    }),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (CouponType $state): string => $state->label())
                    ->color(fn (CouponType $state): string => match ($state) {
                        CouponType::Percentage => 'success',
                        CouponType::Fixed => 'warning',
                        CouponType::FreeShipping => 'info',
                    }),
                TextColumn::make('value')
                    ->label('Discount')
                    ->formatStateUsing(function (int $state, Coupon $record): string {
                        return match ($record->type) {
                            CouponType::Percentage => rtrim(rtrim(number_format($state / 100, 2), '0'), '.').'% off',
                            CouponType::Fixed => Money::ofPence($state)->format().' off',
                            CouponType::FreeShipping => 'Free UK delivery',
                        };
                    })
                    ->description(fn (Coupon $record): string => $record->min_subtotal_pence !== null
                        ? 'Min spend '.Money::ofPence($record->min_subtotal_pence)->format()
                        : 'No minimum spend'),
                TextColumn::make('used_count')
                    ->label('Usage')
                    ->formatStateUsing(fn (int $state, Coupon $record): string => $record->usage_limit !== null
                        ? "{$state} / {$record->usage_limit}"
                        : "{$state} / ∞")
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->label('Expiry')
                    ->formatStateUsing(fn (?object $state, Coupon $record): string => $record->expires_at !== null
                        ? $record->expires_at->format('d/m/Y H:i')
                        : 'No expiry')
                    ->badge()
                    ->color(function (Coupon $record): string {
                        if ($record->expires_at === null) {
                            return 'gray';
                        }

                        return $record->expires_at->isPast() ? 'danger' : 'success';
                    }),
                ToggleColumn::make('is_active')
                    ->label('Active'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options(collect(CouponType::cases())->mapWithKeys(fn (CouponType $t) => [$t->value => $t->label()])),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('duplicate')
                    ->label('Duplicate')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->color('gray')
                    ->action(function (Coupon $record): void {
                        $copy = $record->replicate(['used_count']);
                        $copy->code = $record->code.'-COPY-'.rand(10, 99);
                        $copy->used_count = 0;
                        $copy->is_active = false;
                        $copy->save();

                        Notification::make()
                            ->title('Coupon duplicated')
                            ->body("Created inactive copy: {$copy->code}")
                            ->success()
                            ->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

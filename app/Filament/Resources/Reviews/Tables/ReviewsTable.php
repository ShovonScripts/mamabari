<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews\Tables;

use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Services\ReviewService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReviewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product.name')->searchable()->limit(30),
                TextColumn::make('user.name')->label('Customer'),
                TextColumn::make('rating')->sortable(),
                IconColumn::make('order_item_id')->label('Verified')->boolean(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (ReviewStatus $state): string => $state->label()),
                TextColumn::make('created_at')->dateTime('d/m/Y'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ReviewStatus::cases())->mapWithKeys(fn (ReviewStatus $s) => [$s->value => $s->label()])),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('approve')
                    ->color('success')
                    ->visible(fn (Review $record): bool => $record->status !== ReviewStatus::Approved)
                    ->action(fn (Review $record, ReviewService $reviews) => $reviews->moderate($record, ReviewStatus::Approved)),
                Action::make('reject')
                    ->color('danger')
                    ->visible(fn (Review $record): bool => $record->status !== ReviewStatus::Rejected)
                    ->action(fn (Review $record, ReviewService $reviews) => $reviews->moderate($record, ReviewStatus::Rejected)),
            ]);
    }
}

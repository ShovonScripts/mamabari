<?php

declare(strict_types=1);

namespace App\Filament\Resources\OrderReturns\Tables;

use App\Enums\ReturnStatus;
use App\Models\OrderReturn;
use App\Services\ReturnService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrderReturnsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.number')->label('Order')->searchable(),
                TextColumn::make('reason')->limit(35),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (ReturnStatus $state): string => $state->label()),
                TextColumn::make('created_at')->dateTime('d/m/Y H:i'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ReturnStatus::cases())->mapWithKeys(fn (ReturnStatus $s) => [$s->value => $s->label()])),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('approve')
                    ->color('success')
                    ->visible(fn (OrderReturn $record): bool => $record->status === ReturnStatus::Requested)
                    ->schema([Textarea::make('admin_note')->label('Return instructions')])
                    ->action(fn (OrderReturn $record, array $data, ReturnService $returns) => $returns->updateStatus($record, ReturnStatus::Approved, isset($data['admin_note']) ? (string) $data['admin_note'] : null)),
                Action::make('markReceived')
                    ->label('Mark received')
                    ->visible(fn (OrderReturn $record): bool => $record->status === ReturnStatus::Approved)
                    ->action(fn (OrderReturn $record, ReturnService $returns) => $returns->updateStatus($record, ReturnStatus::Received)),
            ]);
    }
}

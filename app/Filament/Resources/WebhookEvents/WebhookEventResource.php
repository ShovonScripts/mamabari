<?php

declare(strict_types=1);

namespace App\Filament\Resources\WebhookEvents;

use App\Filament\Resources\WebhookEvents\Pages\ListWebhookEvents;
use App\Models\WebhookEvent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class WebhookEventResource extends Resource
{
    protected static ?string $model = WebhookEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Webhook Events';

    protected static ?int $navigationSort = 4;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('event_id')
                    ->label('Event ID')
                    ->searchable()
                    ->copyable()
                    ->limit(26),
                TextColumn::make('type')
                    ->label('Event Type')
                    ->searchable()
                    ->badge()
                    ->color('info'),
                TextColumn::make('payment_reference')
                    ->label('Payment Ref')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'processed' => 'success',
                        'failed' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('error_message')
                    ->label('Error')
                    ->limit(32)
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Received At')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('processed_at')
                    ->label('Processed At')
                    ->dateTime('d/m/Y H:i:s')
                    ->placeholder('Pending')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'received' => 'Received',
                        'processed' => 'Processed',
                        'failed' => 'Failed',
                    ]),
                SelectFilter::make('type')
                    ->options([
                        'payment_intent.succeeded' => 'payment_intent.succeeded',
                        'payment_intent.payment_failed' => 'payment_intent.payment_failed',
                        'payment_intent.canceled' => 'payment_intent.canceled',
                        'charge.refunded' => 'charge.refunded',
                        'refund.updated' => 'refund.updated',
                        'charge.dispute.created' => 'charge.dispute.created',
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWebhookEvents::route('/'),
        ];
    }
}

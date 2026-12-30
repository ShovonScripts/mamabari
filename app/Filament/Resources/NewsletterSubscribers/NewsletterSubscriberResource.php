<?php

declare(strict_types=1);

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Models\NewsletterSubscriber;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Newsletter';

    protected static ?int $navigationSort = 5;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = NewsletterSubscriber::query()
            ->whereNotNull('confirmed_at')
            ->whereNull('unsubscribed_at')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')->searchable()->sortable()->copyable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->getStateUsing(function (NewsletterSubscriber $record): string {
                        if ($record->unsubscribed_at !== null) {
                            return 'Unsubscribed';
                        }
                        if ($record->confirmed_at !== null) {
                            return 'Confirmed';
                        }

                        return 'Pending confirmation';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Confirmed' => 'success',
                        'Unsubscribed' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')->label('Subscribed')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('confirmed_at')->label('Confirmed')->dateTime('d/m/Y H:i')->placeholder('—')->sortable(),
                TextColumn::make('unsubscribed_at')->label('Unsubscribed')->dateTime('d/m/Y H:i')->placeholder('—')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'confirmed' => 'Confirmed',
                        'pending' => 'Pending confirmation',
                        'unsubscribed' => 'Unsubscribed',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'confirmed' => $query->whereNotNull('confirmed_at')->whereNull('unsubscribed_at'),
                            'pending' => $query->whereNull('confirmed_at')->whereNull('unsubscribed_at'),
                            'unsubscribed' => $query->whereNotNull('unsubscribed_at'),
                            default => $query,
                        };
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('exportConfirmedCsv')
                        ->label('Export Confirmed CSV')
                        ->icon(Heroicon::OutlinedDocumentArrowDown)
                        ->action(function (Collection $records): StreamedResponse {
                            return response()->streamDownload(function () use ($records): void {
                                $out = fopen('php://output', 'w');
                                if ($out === false) {
                                    return;
                                }
                                fputcsv($out, ['Email', 'Confirmed At']);
                                foreach ($records as $record) {
                                    // UK GDPR / PECR: only export subscribers with active double-opt-in consent
                                    if (! $record instanceof NewsletterSubscriber || $record->confirmed_at === null || $record->unsubscribed_at !== null) {
                                        continue;
                                    }
                                    fputcsv($out, [$record->email, $record->confirmed_at->format('Y-m-d H:i')]);
                                }
                                fclose($out);
                            }, 'mamabari-confirmed-subscribers.csv', ['Content-Type' => 'text/csv']);
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsletterSubscribers::route('/'),
        ];
    }
}

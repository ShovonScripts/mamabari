<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\GdprService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('roles')->withCount('orders'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('roles.name')
                    ->badge()
                    ->label('Roles')
                    ->formatStateUsing(fn (string $state): string => str_replace('_', ' ', ucwords($state, '_')))
                    ->color(fn (string $state): string => match ($state) {
                        UserRole::SuperAdmin->value => 'danger',
                        UserRole::Admin->value => 'warning',
                        UserRole::Manager->value => 'info',
                        UserRole::Support->value => 'primary',
                        default => 'gray',
                    }),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('orders_count')
                    ->label('Orders')
                    ->sortable(),
                TextColumn::make('last_login_at')
                    ->label('Last login')
                    ->since()
                    ->placeholder('Never')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('account_type')
                    ->label('Account Type')
                    ->options([
                        'staff' => 'Staff & Admins',
                        'customer' => 'Customers',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'staff' => $query->whereHas('roles', fn (Builder $q) => $q->whereIn('name', UserRole::staffRoles())),
                            'customer' => $query->whereDoesntHave('roles', fn (Builder $q) => $q->whereIn('name', UserRole::staffRoles())),
                            default => $query,
                        };
                    }),
                SelectFilter::make('role')
                    ->label('Role')
                    ->relationship('roles', 'name')
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label('Active Status'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('exportGdpr')
                    ->label('GDPR Export')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('gray')
                    ->action(function (User $record, GdprService $gdpr): StreamedResponse {
                        $data = $gdpr->exportUserData($record);

                        return response()->streamDownload(
                            static fn () => print (json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)),
                            "gdpr-export-user-{$record->id}.json",
                            ['Content-Type' => 'application/json'],
                        );
                    }),
                Action::make('anonymise')
                    ->label('Anonymise')
                    ->icon(Heroicon::OutlinedUserMinus)
                    ->color('danger')
                    ->visible(fn (User $record): bool => (auth()->user()?->hasRole(UserRole::SuperAdmin->value) || auth()->user()?->can('manage_users'))
                        && ! $record->hasRole(UserRole::SuperAdmin->value)
                        && $record->id !== auth()->id())
                    ->requiresConfirmation()
                    ->modalHeading('Anonymise Customer Data (UK GDPR)')
                    ->modalDescription('This permanently removes personal details while retaining order accounting records. This cannot be undone.')
                    ->action(function (User $record, GdprService $gdpr): void {
                        $gdpr->anonymiseUser($record);
                        Notification::make()->title('Customer data anonymised.')->success()->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('activate')
                        ->label('Activate selected')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->visible(fn (): bool => auth()->user()?->hasRole(UserRole::SuperAdmin->value) || (auth()->user()?->can('manage_users') ?? false))
                        ->action(function (Collection $records): void {
                            $records->each(function (Model $record): void {
                                if ($record instanceof User) {
                                    $record->update(['is_active' => true]);
                                }
                            });
                            Notification::make()->title('Selected users activated.')->success()->send();
                        }),
                    BulkAction::make('deactivate')
                        ->label('Deactivate selected')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn (): bool => auth()->user()?->hasRole(UserRole::SuperAdmin->value) || (auth()->user()?->can('manage_users') ?? false))
                        ->action(function (Collection $records): void {
                            $skipped = 0;
                            $records->each(function (Model $record) use (&$skipped): void {
                                if (! $record instanceof User) {
                                    return;
                                }
                                if ($record->hasRole(UserRole::SuperAdmin->value) || $record->id === auth()->id()) {
                                    $skipped++;

                                    return;
                                }
                                $record->update(['is_active' => false]);
                            });

                            $msg = $skipped > 0
                                ? "Users deactivated ({$skipped} protected account(s) skipped)."
                                : 'Selected users deactivated.';

                            Notification::make()->title($msg)->success()->send();
                        }),
                ]),
            ]);
    }
}

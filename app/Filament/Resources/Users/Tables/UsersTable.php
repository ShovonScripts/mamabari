<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use App\Services\GdprService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable()->sortable(),
                TextColumn::make('roles.name')->badge()->label('Roles'),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('orders_count')->counts('orders')->label('Orders'),
                TextColumn::make('created_at')->dateTime('d/m/Y')->sortable(),
            ])
            ->recordActions([
                Action::make('exportGdpr')
                    ->label('GDPR Export')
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
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Anonymise Customer Data (UK GDPR)')
                    ->modalDescription('This permanently removes personal details while retaining order accounting records. This cannot be undone.')
                    ->action(function (User $record, GdprService $gdpr): void {
                        $gdpr->anonymiseUser($record);
                        Notification::make()->title('Customer data anonymised.')->success()->send();
                    }),
            ]);
    }
}

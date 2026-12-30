<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactMessages\Tables;

use App\Mail\ContactMessageReplyMail;
use App\Models\ContactMessage;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('subject')->limit(40),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'replied' => 'success',
                        'closed' => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('replied_at')->label('Replied')->dateTime('d/m/Y H:i')->placeholder('—')->sortable(),
                TextColumn::make('created_at')->label('Received')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'new' => 'New',
                    'replied' => 'Replied',
                    'closed' => 'Closed',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('reply')
                    ->label('Reply via Email')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color('primary')
                    ->fillForm(fn (ContactMessage $record): array => [
                        'subject' => "Re: {$record->subject}",
                    ])
                    ->schema([
                        TextInput::make('subject')->required()->maxLength(191),
                        Textarea::make('body')->label('Reply Message')->required()->rows(5)->maxLength(4000),
                    ])
                    ->action(function (ContactMessage $record, array $data): void {
                        $subject = (string) $data['subject'];
                        $body = (string) $data['body'];
                        $history = $record->reply_history ?? [];
                        $status = 'queued';
                        $error = null;

                        try {
                            Mail::to($record->email)->queue(new ContactMessageReplyMail($record, $subject, $body));
                        } catch (Throwable $e) {
                            $status = 'failed';
                            $error = $e->getMessage();
                        }

                        $history[] = [
                            'subject' => $subject,
                            'body' => $body,
                            'sent_by' => auth()->user()->name ?? 'Staff',
                            'sent_at' => now('Europe/London')->format('d/m/Y H:i'),
                            'status' => $status,
                            'error' => $error,
                        ];

                        $record->update([
                            'reply_history' => $history,
                            'status' => $status === 'queued' ? 'replied' : $record->status,
                            'replied_at' => $status === 'queued' ? now() : $record->replied_at,
                        ]);

                        if ($status === 'queued') {
                            Notification::make()->title("Reply queued for {$record->email}.")->success()->send();
                        } else {
                            Notification::make()->title('Failed to queue reply')->body((string) $error)->danger()->send();
                        }
                    }),
                Action::make('close')
                    ->label('Mark Closed')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('gray')
                    ->visible(fn (ContactMessage $record): bool => $record->status !== 'closed')
                    ->action(function (ContactMessage $record): void {
                        $record->update(['status' => 'closed']);
                        Notification::make()->title('Message marked as closed.')->success()->send();
                    }),
            ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactMessages\Schemas;

use App\Models\ContactMessage;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class ContactMessageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Customer Enquiry')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->disabled(),
                        TextInput::make('email')->disabled(),
                        TextInput::make('subject')->disabled()->columnSpanFull(),
                        Textarea::make('message')->disabled()->rows(5)->columnSpanFull(),
                        Select::make('status')
                            ->options([
                                'new' => 'New',
                                'replied' => 'Replied',
                                'closed' => 'Closed',
                            ])
                            ->required(),
                        Textarea::make('admin_notes')
                            ->label('Internal Staff Notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('Reply History')
                    ->schema([
                        Placeholder::make('reply_history_display')
                            ->label('')
                            ->content(function (?ContactMessage $record): HtmlString {
                                $history = $record->reply_history ?? [];
                                if ($history === []) {
                                    return new HtmlString('<span style="color:#6b7280;">No replies sent yet.</span>');
                                }

                                $html = '';
                                foreach (array_reverse($history) as $entry) {
                                    $html .= '<div style="padding:8px 0;border-bottom:1px solid #e5e7eb;font-size:13px;">'.
                                        '<strong>'.e((string) ($entry['subject'] ?? 'Reply')).'</strong>'.
                                        ' <span style="color:#6b7280;font-size:11px;">('.e((string) ($entry['sent_at'] ?? '')).' · '.e((string) ($entry['sent_by'] ?? 'Staff')).' · '.e((string) ($entry['status'] ?? 'queued')).')</span>'.
                                        '<div style="margin-top:4px;white-space:pre-line;color:#374151;">'.e((string) ($entry['body'] ?? '')).'</div>'.
                                        '</div>';
                                }

                                return new HtmlString($html);
                            }),
                    ]),
            ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactMessages\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ContactMessageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Enquiry')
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
                    ]),
            ]);
    }
}

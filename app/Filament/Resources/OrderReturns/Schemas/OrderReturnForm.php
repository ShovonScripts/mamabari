<?php

declare(strict_types=1);

namespace App\Filament\Resources\OrderReturns\Schemas;

use App\Enums\ReturnStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderReturnForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Return request')
                    ->columns(2)
                    ->schema([
                        TextInput::make('reason')->disabled(),
                        Select::make('status')
                            ->options(collect(ReturnStatus::cases())->mapWithKeys(fn (ReturnStatus $s) => [$s->value => $s->label()]))
                            ->required(),
                        Textarea::make('customer_comment')->disabled()->columnSpanFull(),
                        Textarea::make('admin_note')->rows(3)->columnSpanFull(),
                    ]),
            ]);
    }
}

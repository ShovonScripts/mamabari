<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order summary')
                    ->columns(2)
                    ->schema([
                        TextInput::make('number')->disabled(),
                        TextInput::make('email')->disabled(),
                        Select::make('status')
                            ->options(collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $s) => [$s->value => $s->label()]))
                            ->required(),
                        Select::make('payment_status')
                            ->options(collect(PaymentStatus::cases())->mapWithKeys(fn (PaymentStatus $s) => [$s->value => $s->label()]))
                            ->disabled(),
                        Textarea::make('customer_note')
                            ->disabled()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}

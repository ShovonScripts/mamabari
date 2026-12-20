<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews\Schemas;

use App\Enums\ReviewStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReviewForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Review details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')->maxLength(191),
                        TextInput::make('rating')->numeric()->minValue(1)->maxValue(5)->required(),
                        Select::make('status')
                            ->options(collect(ReviewStatus::cases())->mapWithKeys(fn (ReviewStatus $s) => [$s->value => $s->label()]))
                            ->required(),
                        Textarea::make('body')->rows(4)->columnSpanFull()->required(),
                    ]),
            ]);
    }
}

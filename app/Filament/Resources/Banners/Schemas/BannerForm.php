<?php

declare(strict_types=1);

namespace App\Filament\Resources\Banners\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Banner details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')->required()->maxLength(191)->columnSpanFull(),
                        Textarea::make('subtitle')->rows(2)->maxLength(320)->columnSpanFull(),
                        TextInput::make('cta_label')->label('Button label')->maxLength(80),
                        TextInput::make('cta_url')
                            ->label('Link / Button URL')
                            ->placeholder('/shop or https://example.com')
                            ->helperText('For Popup Banners, clicking the image opens this link.')
                            ->maxLength(255),
                        Select::make('placement')
                            ->options([
                                'hero' => 'Homepage Hero',
                                'promo_strip' => 'Promo Strip',
                                'category' => 'Category Header',
                                'popup' => 'Popup Banner (Image + Link)',
                            ])
                            ->default('hero')
                            ->required(),
                        TextInput::make('sort_order')->numeric()->default(0),
                        FileUpload::make('image')
                            ->label('Banner Image')
                            ->image()
                            ->disk('public')
                            ->directory('banners')
                            ->helperText('For Popup Banners, a square or 4:5 portrait image looks best.')
                            ->columnSpanFull(),
                        DateTimePicker::make('starts_at'),
                        DateTimePicker::make('ends_at'),
                        Toggle::make('is_active')->label('Active')->default(true),
                    ]),
            ]);
    }
}

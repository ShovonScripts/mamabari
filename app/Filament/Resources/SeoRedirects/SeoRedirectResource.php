<?php

declare(strict_types=1);

namespace App\Filament\Resources\SeoRedirects;

use App\Filament\Resources\SeoRedirects\Pages\CreateSeoRedirect;
use App\Filament\Resources\SeoRedirects\Pages\EditSeoRedirect;
use App\Filament\Resources\SeoRedirects\Pages\ListSeoRedirects;
use App\Models\SeoRedirect;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class SeoRedirectResource extends Resource
{
    protected static ?string $model = SeoRedirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'SEO';

    protected static ?string $navigationLabel = 'Redirects (301/302)';

    protected static ?string $modelLabel = 'URL Redirect';

    protected static ?string $pluralModelLabel = 'URL Redirects';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = SeoRedirect::query()->where('is_active', true)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Redirect Rule')
                    ->description('Automatically redirect old or changed URLs to preserve search rankings.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('source_path')
                            ->label('Source Path')
                            ->placeholder('/old-product-url')
                            ->helperText('Starts with / — trailing slashes are normalised automatically.')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Select::make('status_code')
                            ->label('HTTP Status')
                            ->options([
                                301 => '301 – Permanent Redirect (SEO recommended)',
                                302 => '302 – Temporary Redirect',
                                410 => '410 – Gone (Permanently removed)',
                            ])
                            ->default(301)
                            ->required()
                            ->live(),
                        TextInput::make('target_url')
                            ->label('Target URL / Path')
                            ->placeholder('/shop or https://example.com')
                            ->helperText('Relative path (e.g. /category/clothing) or full URL. Not needed for 410 Gone.')
                            ->maxLength(500)
                            ->columnSpanFull(),
                        TextInput::make('notes')
                            ->label('Internal Note')
                            ->placeholder('e.g. Old seasonal collection link')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('source_path')
                    ->label('From')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('target_url')
                    ->label('To')
                    ->placeholder('— (410 Gone)')
                    ->searchable()
                    ->limit(45),
                TextColumn::make('status_code')
                    ->label('Type')
                    ->badge()
                    ->color(fn (int $state): string => match ($state) {
                        301 => 'success',
                        302 => 'warning',
                        410 => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('hits')
                    ->label('Hits')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('last_hit_at')
                    ->label('Last Hit')
                    ->since()
                    ->placeholder('Never')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status_code')
                    ->label('Status')
                    ->options([
                        301 => '301 Permanent',
                        302 => '302 Temporary',
                        410 => '410 Gone',
                    ]),
                TernaryFilter::make('is_active')
                    ->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSeoRedirects::route('/'),
            'create' => CreateSeoRedirect::route('/create'),
            'edit' => EditSeoRedirect::route('/{record}/edit'),
        ];
    }
}

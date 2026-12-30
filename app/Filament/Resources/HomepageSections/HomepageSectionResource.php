<?php

declare(strict_types=1);

namespace App\Filament\Resources\HomepageSections;

use App\Filament\Resources\HomepageSections\Pages\CreateHomepageSection;
use App\Filament\Resources\HomepageSections\Pages\EditHomepageSection;
use App\Filament\Resources\HomepageSections\Pages\ListHomepageSections;
use App\Models\HomepageSection;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class HomepageSectionResource extends Resource
{
    protected static ?string $model = HomepageSection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Homepage Sections';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Homepage Section')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Section Title')
                            ->required()
                            ->maxLength(191),
                        Select::make('type')
                            ->label('Section Type')
                            ->options([
                                'featured_products' => 'Featured Products',
                                'new_arrivals' => 'New Arrivals',
                                'best_sellers' => 'Best Sellers',
                                'category_showcase' => 'Category Showcase',
                                'promotional' => 'Promotional Section',
                                'banner' => 'Banner Section',
                                'custom_content' => 'Custom Content Section',
                            ])
                            ->required(),
                        TextInput::make('config.subtitle')
                            ->label('Subtitle (optional)')
                            ->maxLength(255),
                        TextInput::make('sort_order')
                            ->label('Display Order')
                            ->numeric()
                            ->default(0),
                        Textarea::make('config.body')
                            ->label('Custom Content / Promo Text (optional)')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('config.cta_label')
                            ->label('Button Label (optional)')
                            ->maxLength(80),
                        TextInput::make('config.cta_url')
                            ->label('Button URL (optional)')
                            ->maxLength(255),
                        Toggle::make('is_active')
                            ->label('Enabled on Homepage')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucwords(str_replace('_', ' ', $state))),
                TextColumn::make('sort_order')->label('Order')->sortable(),
                ToggleColumn::make('is_active')->label('Active'),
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
            'index' => ListHomepageSections::route('/'),
            'create' => CreateHomepageSection::route('/create'),
            'edit' => EditHomepageSection::route('/{record}/edit'),
        ];
    }
}

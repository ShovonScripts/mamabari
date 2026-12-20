<?php

declare(strict_types=1);

namespace App\Filament\Resources\Combos;

use App\Filament\Resources\Combos\Pages\CreateCombo;
use App\Filament\Resources\Combos\Pages\EditCombo;
use App\Filament\Resources\Combos\Pages\ListCombos;
use App\Models\Combo;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ComboResource extends Resource
{
    protected static ?string $model = Combo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Combo Deals';

    protected static ?string $modelLabel = 'Combo Deal';

    protected static ?string $pluralModelLabel = 'Combo Deals';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $count = Combo::query()->live()->count();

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
                Section::make('Combo / Bundle Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Combo Title')
                            ->placeholder('e.g. Festive Jamdani & Tea Gift Box')
                            ->required()
                            ->maxLength(191)
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Short Description')
                            ->rows(2)
                            ->maxLength(600)
                            ->columnSpanFull(),
                        TextInput::make('combo_price_pence')
                            ->label('Combo Selling Price (£)')
                            ->prefix('£')
                            ->numeric()
                            ->required()
                            ->minValue(0.01)
                            ->formatStateUsing(fn (mixed $state): string => filled($state) ? number_format(((float) $state) / 100, 2, '.', '') : '')
                            ->dehydrateStateUsing(fn (mixed $state): int => (int) round(((float) ($state ?? 0)) * 100)),
                        TextInput::make('sort_order')
                            ->label('Display Order')
                            ->numeric()
                            ->default(0),
                        FileUpload::make('image')
                            ->label('Combo Cover Image (Optional)')
                            ->helperText('If left blank, the first included product image is used automatically.')
                            ->image()
                            ->disk('public')
                            ->directory('combos')
                            ->columnSpanFull(),
                        DateTimePicker::make('starts_at')
                            ->label('Starts At (Optional)'),
                        DateTimePicker::make('ends_at')
                            ->label('Ends At (Optional)'),
                        Toggle::make('is_featured')
                            ->label('Featured Combo')
                            ->default(false),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ]),

                Section::make('Included Products')
                    ->description('Choose which products and quantities are bundled in this combo deal.')
                    ->schema([
                        Repeater::make('items')
                            ->relationship()
                            ->columns(3)
                            ->defaultItems(2)
                            ->minItems(2)
                            ->schema([
                                Select::make('product_id')
                                    ->label('Product')
                                    ->relationship('product', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->columnSpan(2),
                                TextInput::make('quantity')
                                    ->label('Qty')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1)
                                    ->required(),
                            ])
                            ->addActionLabel('+ Add Another Product'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['items.product.media'])->withCount('items'))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('')
                    ->getStateUsing(fn (Combo $record): ?string => $record->imageUrl())
                    ->square()
                    ->imageSize(48),
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Combo $record): string => "{$record->items_count} products bundled"),
                TextColumn::make('combo_price_pence')
                    ->label('Combo Price')
                    ->formatStateUsing(fn (int $state): string => Money::ofPence($state)->format())
                    ->description(function (Combo $record): ?string {
                        $savings = $record->savingsPence();
                        if ($savings <= 0) {
                            return null;
                        }

                        return 'Save '.Money::ofPence($savings)->format()." (-{$record->savingsPercent()}%)";
                    })
                    ->sortable(),
                ToggleColumn::make('is_featured')
                    ->label('Featured'),
                ToggleColumn::make('is_active')
                    ->label('Active'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url('/combos', shouldOpenInNewTab: true),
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
            'index' => ListCombos::route('/'),
            'create' => CreateCombo::route('/create'),
            'edit' => EditCombo::route('/{record}/edit'),
        ];
    }
}

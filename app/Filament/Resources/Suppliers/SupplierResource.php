<?php

declare(strict_types=1);

namespace App\Filament\Resources\Suppliers;

use App\Filament\Resources\Suppliers\Pages\CreateSupplier;
use App\Filament\Resources\Suppliers\Pages\EditSupplier;
use App\Filament\Resources\Suppliers\Pages\ListSuppliers;
use App\Models\Supplier;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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

class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Inventory';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Supplier Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->required()->maxLength(191),
                        TextInput::make('company_name')->maxLength(191),
                        TextInput::make('contact_person')->maxLength(191),
                        TextInput::make('reference_code')->label('Supplier Reference')->unique(ignoreRecord: true)->maxLength(64),
                        TextInput::make('email')->email()->maxLength(191),
                        TextInput::make('phone')->tel()->maxLength(40),
                        TextInput::make('country')->default('United Kingdom')->maxLength(80),
                        TextInput::make('postcode')->label('UK Postcode')->maxLength(16),
                        TextInput::make('payment_terms')->placeholder('e.g. Net 30 days')->maxLength(120),
                        Toggle::make('is_active')->label('Active')->default(true),
                        Textarea::make('address')->rows(2)->columnSpanFull(),
                        Textarea::make('notes')->rows(2)->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->description(fn (Supplier $record): ?string => $record->company_name),
                TextColumn::make('contact_person')->placeholder('—'),
                TextColumn::make('email')->placeholder('—'),
                TextColumn::make('purchase_orders_count')->counts('purchaseOrders')->label('POs'),
                TextColumn::make('total_purchased')
                    ->label('Total Purchased')
                    ->getStateUsing(fn (Supplier $record): string => Money::ofPence($record->totalPurchaseValuePence())->format()),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSuppliers::route('/'),
            'create' => CreateSupplier::route('/create'),
            'edit' => EditSupplier::route('/{record}/edit'),
        ];
    }
}

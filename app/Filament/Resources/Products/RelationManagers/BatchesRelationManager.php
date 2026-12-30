<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\ProductBatch;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BatchesRelationManager extends RelationManager
{
    protected static string $relationship = 'batches';

    protected static ?string $title = 'Batches & Expiry (FEFO)';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('batch_number')
                    ->required()
                    ->maxLength(100),
                TextInput::make('quantity')
                    ->label('Stock Quantity')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                DatePicker::make('manufacturing_date')
                    ->label('Manufacturing Date (optional)'),
                DatePicker::make('best_before_date')
                    ->label('Best Before Date (quality)')
                    ->helperText('Distinct from Use By. Required for ambient tea/spices/pantry.'),
                DatePicker::make('use_by_date')
                    ->label('Use By Date (safety)')
                    ->helperText('Strict food-safety cutoff. Expired Use By batches cannot be allocated.'),
                Select::make('status')
                    ->options([
                        'active' => 'Active',
                        'quarantined' => 'Quarantined / Hold',
                        'expired' => 'Expired',
                        'depleted' => 'Depleted',
                    ])
                    ->default('active')
                    ->required(),
                TextInput::make('storage_location')
                    ->label('Storage Location (e.g. Shelf A3 / Chiller 1)')
                    ->maxLength(120),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('batch_number')->searchable()->sortable(),
                TextColumn::make('quantity')->badge()->sortable(),
                TextColumn::make('best_before_date')->date('d/m/Y')->placeholder('—')->sortable(),
                TextColumn::make('use_by_date')->date('d/m/Y')->placeholder('—')->sortable(),
                TextColumn::make('expiry_health')
                    ->label('Expiry Status')
                    ->badge()
                    ->getStateUsing(function (ProductBatch $record): string {
                        if ($record->isExpired()) {
                            return 'Expired';
                        }
                        if ($record->isNearExpiry(30)) {
                            return 'Near Expiry (≤30d)';
                        }

                        return $record->effectiveExpiryDate() !== null ? 'OK' : 'No Date';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Expired' => 'danger',
                        'Near Expiry (≤30d)' => 'warning',
                        'OK' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('status')->badge(),
                TextColumn::make('storage_location')->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make(),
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
}

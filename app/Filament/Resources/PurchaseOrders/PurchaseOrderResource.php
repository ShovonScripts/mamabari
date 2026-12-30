<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrders;

use App\Filament\Resources\PurchaseOrders\Pages\CreatePurchaseOrder;
use App\Filament\Resources\PurchaseOrders\Pages\EditPurchaseOrder;
use App\Filament\Resources\PurchaseOrders\Pages\ListPurchaseOrders;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use RuntimeException;
use UnitEnum;

class PurchaseOrderResource extends Resource
{
    protected static ?string $model = PurchaseOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Inventory';

    protected static ?string $navigationLabel = 'Purchase Orders';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Purchase Order Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('number')
                            ->label('PO Number')
                            ->default(fn (): string => 'PO-'.now('Europe/London')->format('Y').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)))
                            ->required()
                            ->maxLength(64)
                            ->unique(ignoreRecord: true),
                        Select::make('supplier_id')
                            ->label('Supplier')
                            ->relationship('supplier', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('warehouse_id')
                            ->label('Receiving Warehouse')
                            ->relationship('warehouse', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        DatePicker::make('expected_delivery_date')
                            ->label('Expected Delivery Date')
                            ->nullable(),
                        TextInput::make('supplier_invoice_ref')
                            ->label('Supplier Invoice Reference')
                            ->maxLength(120)
                            ->nullable(),
                        TextInput::make('status')
                            ->label('Status')
                            ->default('draft')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(fn (?string $state): string => ucfirst(str_replace('_', ' ', $state ?? 'draft'))),
                        FileUpload::make('invoice_path')
                            ->label('Supplier Invoice (PDF / Image)')
                            ->disk('local')
                            ->directory('purchase-invoices')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(5120)
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->label('Internal Notes')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
                Section::make('Line Items')
                    ->schema([
                        Repeater::make('items')
                            ->relationship('items')
                            ->columns(4)
                            ->defaultItems(1)
                            ->disabled(fn (?PurchaseOrder $record): bool => $record !== null && $record->status !== 'draft')
                            ->schema([
                                Select::make('product_id')
                                    ->label('Product')
                                    ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id'))
                                    ->searchable()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(fn ($set) => $set('variant_id', null))
                                    ->columnSpan(2),
                                Select::make('variant_id')
                                    ->label('Variant (optional)')
                                    ->options(fn ($get) => filled($get('product_id'))
                                        ? ProductVariant::query()->where('product_id', $get('product_id'))->pluck('sku', 'id')
                                        : [])
                                    ->searchable()
                                    ->nullable()
                                    ->columnSpan(2),
                                TextInput::make('ordered_quantity')
                                    ->label('Ordered Qty')
                                    ->numeric()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required(),
                                TextInput::make('unit_cost_pence')
                                    ->label('Unit Cost (£)')
                                    ->prefix('£')
                                    ->numeric()
                                    ->step('0.01')
                                    ->minValue(0)
                                    ->required()
                                    ->formatStateUsing(fn (mixed $state): string => filled($state) ? number_format(((float) $state) / 100, 2, '.', '') : '')
                                    ->dehydrateStateUsing(fn (mixed $state): int => (int) round(((float) ($state ?? 0)) * 100)),
                                TextInput::make('batch_number')
                                    ->label('Expected Batch #')
                                    ->maxLength(80)
                                    ->nullable(),
                                DatePicker::make('best_before_date')
                                    ->label('Best Before')
                                    ->nullable(),
                                DatePicker::make('use_by_date')
                                    ->label('Use By')
                                    ->nullable(),
                                TextInput::make('received_quantity')
                                    ->label('Received')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->default(0),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->label('PO #')->searchable()->sortable()->weight('bold'),
                TextColumn::make('supplier.name')->label('Supplier')->searchable()->sortable(),
                TextColumn::make('warehouse.name')->label('Warehouse')->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'submitted' => 'info',
                        'partially_received' => 'warning',
                        'received' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst(str_replace('_', ' ', $state))),
                TextColumn::make('items_count')->counts('items')->label('Lines'),
                TextColumn::make('total_cost_pence')
                    ->label('Total Cost')
                    ->formatStateUsing(fn (int $state): string => Money::ofPence($state)->format())
                    ->sortable(),
                TextColumn::make('expected_delivery_date')->date('d/m/Y')->label('Expected')->placeholder('—'),
                TextColumn::make('created_at')->date('d/m/Y')->label('Created')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'submitted' => 'Submitted',
                    'partially_received' => 'Partially Received',
                    'received' => 'Received',
                    'cancelled' => 'Cancelled',
                ]),
                SelectFilter::make('supplier_id')->label('Supplier')->relationship('supplier', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('submit')
                    ->label('Submit')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color('info')
                    ->visible(fn (PurchaseOrder $record): bool => $record->status === 'draft')
                    ->requiresConfirmation()
                    ->action(function (PurchaseOrder $record): void {
                        try {
                            app(PurchaseOrderService::class)->submit($record);
                            Notification::make()->title("PO {$record->number} submitted")->success()->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('receive')
                    ->label('Receive Stock')
                    ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
                    ->color('success')
                    ->visible(fn (PurchaseOrder $record): bool => in_array($record->status, ['submitted', 'partially_received'], true))
                    ->modalHeading(fn (PurchaseOrder $record): string => "Receive Goods — {$record->number}")
                    ->form(function (PurchaseOrder $record): array {
                        $record->loadMissing(['items.product', 'items.variant']);
                        $rows = [];
                        foreach ($record->items as $item) {
                            if ($item->remainingQuantity() <= 0) {
                                continue;
                            }
                            $label = $item->product->name.($item->variant ? " ({$item->variant->sku})" : '');
                            $rows[] = [
                                'item_id' => $item->id,
                                'product_label' => "{$label} — Remaining: {$item->remainingQuantity()}",
                                'quantity' => $item->remainingQuantity(),
                                'batch_number' => $item->batch_number,
                                'best_before_date' => $item->best_before_date?->format('Y-m-d'),
                                'use_by_date' => $item->use_by_date?->format('Y-m-d'),
                            ];
                        }

                        return [
                            Repeater::make('receipts')
                                ->label('Items to Receive')
                                ->default($rows)
                                ->addable(false)
                                ->deletable(false)
                                ->reorderable(false)
                                ->columns(4)
                                ->schema([
                                    Hidden::make('item_id'),
                                    TextInput::make('product_label')->label('Product')->disabled()->dehydrated(false)->columnSpan(4),
                                    TextInput::make('quantity')->label('Receive Qty')->numeric()->minValue(0)->required(),
                                    TextInput::make('batch_number')->label('Batch #')->maxLength(80),
                                    DatePicker::make('best_before_date')->label('Best Before'),
                                    DatePicker::make('use_by_date')->label('Use By'),
                                ]),
                        ];
                    })
                    ->action(function (PurchaseOrder $record, array $data): void {
                        $receipts = [];
                        foreach ($data['receipts'] ?? [] as $row) {
                            $receipts[(int) $row['item_id']] = [
                                'quantity' => (int) ($row['quantity'] ?? 0),
                                'batch_number' => $row['batch_number'] ?? null,
                                'best_before_date' => $row['best_before_date'] ?? null,
                                'use_by_date' => $row['use_by_date'] ?? null,
                            ];
                        }

                        try {
                            app(PurchaseOrderService::class)->receiveItems($record, $receipts, auth()->user());
                            Notification::make()->title("Stock received for {$record->number}")->success()->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('cancel')
                    ->label('Cancel')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (PurchaseOrder $record): bool => in_array($record->status, ['draft', 'submitted', 'partially_received'], true))
                    ->requiresConfirmation()
                    ->action(function (PurchaseOrder $record): void {
                        try {
                            app(PurchaseOrderService::class)->cancel($record);
                            Notification::make()->title("PO {$record->number} cancelled")->warning()->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPurchaseOrders::route('/'),
            'create' => CreatePurchaseOrder::route('/create'),
            'edit' => EditPurchaseOrder::route('/{record}/edit'),
        ];
    }
}

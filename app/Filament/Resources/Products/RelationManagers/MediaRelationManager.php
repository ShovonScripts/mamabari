<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaRelationManager extends RelationManager
{
    protected static string $relationship = 'media';

    protected static ?string $title = 'Product Images & Gallery';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('collection_name', 'gallery'))
            ->defaultSort('order_column')
            ->reorderable('order_column')
            ->recordTitleAttribute('file_name')
            ->columns([
                ImageColumn::make('preview')
                    ->label('Preview')
                    ->getStateUsing(fn (Media $record): string => $record->hasGeneratedConversion('thumb')
                        ? $record->getUrl('thumb')
                        : $record->getUrl())
                    ->square()
                    ->imageSize(72),
                TextColumn::make('file_name')
                    ->label('File')
                    ->limit(36)
                    ->description(fn (Media $record): string => strtoupper(pathinfo($record->file_name, PATHINFO_EXTENSION)).' · '.number_format($record->size / 1024, 1).' KB'),
                TextColumn::make('order_column')
                    ->label('Position')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => $state === 1 ? 'Main Image' : "#{$state}")
                    ->color(fn (int $state): string => $state === 1 ? 'success' : 'gray')
                    ->sortable(),
                TextColumn::make('conversions')
                    ->label('WebP Optimized')
                    ->badge()
                    ->getStateUsing(fn (Media $record): string => $record->hasGeneratedConversion('card') ? 'WebP Ready' : 'Original')
                    ->color(fn (Media $record): string => $record->hasGeneratedConversion('card') ? 'success' : 'warning'),
            ])
            ->headerActions([
                Action::make('uploadImages')
                    ->label('Upload Images')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('primary')
                    ->schema([
                        FileUpload::make('images')
                            ->label('Product Photos (JPEG, PNG or WebP — max 5 MB each)')
                            ->helperText('Automatically converted to WebP (thumb, card, large). Drag rows after upload to reorder.')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->disk('public')
                            ->directory('tmp-product-uploads')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(5120)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        /** @var Product $product */
                        $product = $this->getOwnerRecord();
                        $paths = is_array($data['images'] ?? null) ? $data['images'] : [];
                        $added = 0;

                        foreach ($paths as $relativePath) {
                            if (! is_string($relativePath) || ! Storage::disk('public')->exists($relativePath)) {
                                continue;
                            }

                            $product->addMediaFromDisk($relativePath, 'public')
                                ->withCustomProperties(['alt' => $product->name])
                                ->toMediaCollection('gallery');

                            Storage::disk('public')->delete($relativePath);
                            $added++;
                        }

                        Notification::make()
                            ->title("{$added} image(s) added & converted to WebP")
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('makeMain')
                    ->label('Set as Main')
                    ->icon(Heroicon::OutlinedStar)
                    ->color('warning')
                    ->visible(fn (Media $record): bool => (int) $record->order_column !== 1)
                    ->action(function (Media $record): void {
                        /** @var Product $product */
                        $product = $this->getOwnerRecord();
                        $orderedIds = $product->getMedia('gallery')
                            ->pluck('id')
                            ->reject(fn ($id): bool => (int) $id === (int) $record->id)
                            ->prepend((int) $record->id)
                            ->values()
                            ->all();

                        Media::setNewOrder($orderedIds);

                        Notification::make()
                            ->title('Main product image updated')
                            ->success()
                            ->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        /** @var Product $product */
        $product = $this->getRecord();
        $paths = $this->form->getRawState()['gallery_uploads'] ?? [];

        if (! is_array($paths) || $paths === []) {
            return;
        }

        foreach ($paths as $relativePath) {
            if (! is_string($relativePath) || ! Storage::disk('public')->exists($relativePath)) {
                continue;
            }

            $product->addMediaFromDisk($relativePath, 'public')
                ->withCustomProperties(['alt' => $product->name])
                ->toMediaCollection('gallery');

            Storage::disk('public')->delete($relativePath);
        }
    }
}

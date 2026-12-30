<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function afterCreate(): void
    {
        /** @var Product $product */
        $product = $this->getRecord();
        $paths = $this->form->getRawState()['gallery_uploads'] ?? [];

        if (! is_array($paths)) {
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

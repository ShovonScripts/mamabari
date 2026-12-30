<?php

declare(strict_types=1);

namespace App\Filament\Resources\SizeGuides\Pages;

use App\Filament\Resources\SizeGuides\SizeGuideResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSizeGuide extends CreateRecord
{
    protected static string $resource = SizeGuideResource::class;
}

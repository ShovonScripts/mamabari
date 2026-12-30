<?php

declare(strict_types=1);

namespace App\Filament\Resources\SizeGuides\Pages;

use App\Filament\Resources\SizeGuides\SizeGuideResource;
use Filament\Resources\Pages\ListRecords;

class ListSizeGuides extends ListRecords
{
    protected static string $resource = SizeGuideResource::class;
}

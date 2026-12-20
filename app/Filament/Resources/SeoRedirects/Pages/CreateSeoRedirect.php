<?php

declare(strict_types=1);

namespace App\Filament\Resources\SeoRedirects\Pages;

use App\Filament\Resources\SeoRedirects\SeoRedirectResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSeoRedirect extends CreateRecord
{
    protected static string $resource = SeoRedirectResource::class;
}

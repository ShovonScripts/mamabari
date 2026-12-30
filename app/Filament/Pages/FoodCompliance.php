<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Services\FoodComplianceService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class FoodCompliance extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Catalogue';

    protected static ?string $navigationLabel = 'Food Compliance';

    protected static ?string $title = 'UK Food & Expiry Compliance';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.food-compliance';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasRole('super_admin') || $user->can('manage_products') || $user->can('view_reports'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'report' => app(FoodComplianceService::class)->report(30),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\InventoryMovements\Schemas;

use Filament\Schemas\Schema;

class InventoryMovementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
            ]);
    }
}

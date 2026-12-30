<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(function (): bool {
                    /** @var User $record */
                    $record = $this->getRecord();

                    return $record->id !== auth()->id()
                        && ! $record->hasRole(UserRole::SuperAdmin->value);
                }),
            ForceDeleteAction::make()
                ->visible(function (): bool {
                    /** @var User $record */
                    $record = $this->getRecord();

                    return $record->id !== auth()->id()
                        && ! $record->hasRole(UserRole::SuperAdmin->value);
                }),
            RestoreAction::make(),
        ];
    }
}

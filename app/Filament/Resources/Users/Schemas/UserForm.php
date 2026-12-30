<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Full name')
                            ->required()
                            ->maxLength(191),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->required()
                            ->maxLength(191)
                            ->unique(ignoreRecord: true),
                        TextInput::make('phone')
                            ->label('UK phone number (optional)')
                            ->tel()
                            ->maxLength(32),
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->helperText(fn (string $operation): string => $operation === 'create'
                                ? 'Minimum 8 characters.'
                                : 'Leave blank to keep the current password.')
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->rule(Password::defaults())
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->dehydrateStateUsing(fn (string $state): string => Hash::make($state)),
                    ]),

                Section::make('Access & Role Assignment')
                    ->columns(2)
                    ->schema([
                        Select::make('roles')
                            ->label('Assigned Roles')
                            ->relationship(
                                name: 'roles',
                                titleAttribute: 'name',
                                modifyQueryUsing: function ($query): void {
                                    if (! auth()->user()?->hasRole(UserRole::SuperAdmin->value)) {
                                        $query->where('name', '!=', UserRole::SuperAdmin->value);
                                    }
                                },
                            )
                            ->getOptionLabelFromRecordUsing(fn (Role $record): string => str_replace('_', ' ', ucwords($record->name, '_')))
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->required()
                            ->rule(function (?User $record): Closure {
                                return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                    $selectedRoleIds = is_array($value) ? array_map('intval', $value) : [];
                                    $superAdminRoleId = Role::query()->where('name', UserRole::SuperAdmin->value)->value('id');
                                    $actorIsSuperAdmin = auth()->user()?->hasRole(UserRole::SuperAdmin->value) ?? false;

                                    if (! $actorIsSuperAdmin && $superAdminRoleId !== null && in_array((int) $superAdminRoleId, $selectedRoleIds, true)) {
                                        $fail('Only a Super Admin can assign the Super Admin role.');

                                        return;
                                    }

                                    // Prevent removing super_admin from the last active super_admin
                                    if ($record !== null && $record->hasRole(UserRole::SuperAdmin->value)) {
                                        $keepsSuperAdmin = $superAdminRoleId !== null && in_array((int) $superAdminRoleId, $selectedRoleIds, true);
                                        if (! $keepsSuperAdmin && self::activeSuperAdminCountExcluding($record->id) === 0) {
                                            $fail('Cannot remove the Super Admin role from the last active Super Admin.');
                                        }
                                    }
                                };
                            })
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Active account')
                            ->helperText('Inactive users cannot sign in to the storefront or admin panel.')
                            ->default(true)
                            ->rule(function (?User $record): Closure {
                                return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                    if ($record !== null && ! (bool) $value && $record->hasRole(UserRole::SuperAdmin->value)) {
                                        if (self::activeSuperAdminCountExcluding($record->id) === 0) {
                                            $fail('Cannot deactivate the last active Super Admin account.');
                                        }
                                    }
                                };
                            }),
                        Toggle::make('marketing_opt_in')
                            ->label('Marketing email opt-in')
                            ->default(false),
                    ]),
            ]);
    }

    private static function activeSuperAdminCountExcluding(int $userId): int
    {
        return User::query()
            ->role(UserRole::SuperAdmin->value)
            ->where('is_active', true)
            ->whereKeyNot($userId)
            ->count();
    }
}

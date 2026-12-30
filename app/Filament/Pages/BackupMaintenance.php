<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Services\BackupService;
use App\Services\SettingsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class BackupMaintenance extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Backup & Maintenance';

    protected static ?string $title = 'Backup & Maintenance';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.backup-maintenance';

    public bool $maintenanceMode = false;

    public string $maintenanceMessage = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasRole('super_admin') || $user->can('manage_settings'));
    }

    public function mount(): void
    {
        $settings = app(SettingsService::class);
        $this->maintenanceMode = (bool) $settings->get('store_maintenance_mode', false);
        $this->maintenanceMessage = (string) $settings->get(
            'store_maintenance_message',
            'We are carrying out scheduled maintenance to improve your shopping experience. Please check back shortly.',
        );
    }

    public function saveMaintenance(): void
    {
        $settings = app(SettingsService::class);
        $settings->set('store_maintenance_mode', $this->maintenanceMode, 'storefront');
        $settings->set('store_maintenance_message', trim($this->maintenanceMessage), 'storefront');

        Notification::make()
            ->title($this->maintenanceMode ? 'Maintenance mode enabled' : 'Storefront is live')
            ->success()
            ->send();
    }

    public function downloadBackup(string $filename): ?StreamedResponse
    {
        abort_unless(self::canAccess(), 403);

        $safeName = basename($filename);
        $path = 'backups/'.$safeName;

        if (! Storage::disk('local')->exists($path)) {
            Notification::make()->title('Backup file not found')->danger()->send();

            return null;
        }

        return Storage::disk('local')->download($path, $safeName);
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('runBackup')
                ->label('Run Database Backup Now')
                ->icon(Heroicon::OutlinedCloudArrowUp)
                ->color('primary')
                ->requiresConfirmation()
                ->action(function (): void {
                    $result = app(BackupService::class)->createDatabaseBackup();
                    Notification::make()
                        ->title("Backup created: {$result['file']}")
                        ->body(round($result['size_bytes'] / 1024, 1).' KB stored securely outside public web root.')
                        ->success()
                        ->send();
                }),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'backups' => app(BackupService::class)->listBackups(),
        ];
    }
}

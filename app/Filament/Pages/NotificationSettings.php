<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Services\MailConfigService;
use App\Services\TelegramNotificationService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;
use Throwable;
use UnitEnum;

class NotificationSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Telegram & SMTP';

    protected static ?string $title = 'Telegram & Email (SMTP) Settings';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.notification-settings';

    public string $activeTab = 'telegram';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasRole('super_admin') || $user->can('manage_settings'));
    }

    // Telegram settings
    public bool $telegram_enabled = false;

    public string $telegram_bot_token = '';

    public string $telegram_chat_id = '';

    public bool $telegram_notify_new_order = true;

    public bool $telegram_notify_payment_paid = true;

    // SMTP settings
    public bool $smtp_enabled = false;

    public string $smtp_mailer = 'smtp';

    public string $smtp_host = '';

    public string $smtp_port = '587';

    public string $smtp_encryption = 'tls';

    public string $smtp_username = '';

    public string $smtp_password = '';

    public string $smtp_from_address = 'orders@mamabari.co.uk';

    public string $smtp_from_name = 'Mamabari UK';

    public string $admin_alert_email = '';

    public string $test_email_to = '';

    public function mount(): void
    {
        $tg = app(TelegramNotificationService::class)->getSettings();
        $this->telegram_enabled = (bool) $tg['telegram_enabled'];
        $this->telegram_bot_token = (string) $tg['telegram_bot_token'];
        $this->telegram_chat_id = (string) $tg['telegram_chat_id'];
        $this->telegram_notify_new_order = (bool) $tg['telegram_notify_new_order'];
        $this->telegram_notify_payment_paid = (bool) $tg['telegram_notify_payment_paid'];

        $mail = app(MailConfigService::class)->getSettings();
        $this->smtp_enabled = (bool) $mail['smtp_enabled'];
        $this->smtp_mailer = (string) $mail['smtp_mailer'];
        $this->smtp_host = (string) $mail['smtp_host'];
        $this->smtp_port = (string) $mail['smtp_port'];
        $this->smtp_encryption = (string) $mail['smtp_encryption'];
        $this->smtp_username = (string) $mail['smtp_username'];
        $this->smtp_password = (string) $mail['smtp_password'];
        $this->smtp_from_address = (string) $mail['smtp_from_address'];
        $this->smtp_from_name = (string) $mail['smtp_from_name'];
        $this->admin_alert_email = (string) $mail['admin_alert_email'];

        $this->test_email_to = auth()->user()->email ?? '';
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['telegram', 'smtp'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function saveTelegram(): void
    {
        $this->validate([
            'telegram_bot_token' => ['nullable', 'string', 'max:255'],
            'telegram_chat_id' => ['nullable', 'string', 'max:120'],
        ]);

        app(TelegramNotificationService::class)->saveSettings([
            'telegram_enabled' => $this->telegram_enabled,
            'telegram_bot_token' => $this->telegram_bot_token,
            'telegram_chat_id' => $this->telegram_chat_id,
            'telegram_notify_new_order' => $this->telegram_notify_new_order,
            'telegram_notify_payment_paid' => $this->telegram_notify_payment_paid,
        ]);

        Notification::make()
            ->title('Telegram settings saved')
            ->body($this->telegram_enabled ? 'Real-time order notifications are now active.' : 'Telegram notifications are saved (currently disabled).')
            ->success()
            ->send();
    }

    public function sendTestTelegram(): void
    {
        $time = now('Europe/London')->format('d/m/Y H:i');
        $result = app(TelegramNotificationService::class)->sendMessage(
            "🔔 <b>Mamabari Test Alert</b>\n\nYour Telegram order notification bot is connected and working!\n<i>Time (UK): {$time}</i>",
            $this->telegram_bot_token,
            $this->telegram_chat_id,
        );

        Notification::make()
            ->title($result['ok'] ? 'Test message sent!' : 'Telegram test failed')
            ->body($result['message'])
            ->color($result['ok'] ? 'success' : 'danger')
            ->{$result['ok'] ? 'success' : 'danger'}()
            ->send();
    }

    public function saveSmtp(): void
    {
        $this->validate([
            'smtp_mailer' => ['required', 'in:smtp,log'],
            'smtp_host' => ['nullable', 'string', 'max:191'],
            'smtp_port' => ['nullable', 'numeric'],
            'smtp_encryption' => ['required', 'in:tls,ssl,none'],
            'smtp_username' => ['nullable', 'string', 'max:191'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'smtp_from_address' => ['required', 'email', 'max:191'],
            'smtp_from_name' => ['required', 'string', 'max:120'],
            'admin_alert_email' => ['nullable', 'email', 'max:191'],
        ]);

        app(MailConfigService::class)->saveSettings([
            'smtp_enabled' => $this->smtp_enabled,
            'smtp_mailer' => $this->smtp_mailer,
            'smtp_host' => $this->smtp_host,
            'smtp_port' => $this->smtp_port,
            'smtp_encryption' => $this->smtp_encryption,
            'smtp_username' => $this->smtp_username,
            'smtp_password' => $this->smtp_password,
            'smtp_from_address' => $this->smtp_from_address,
            'smtp_from_name' => $this->smtp_from_name,
            'admin_alert_email' => $this->admin_alert_email,
        ]);

        Notification::make()
            ->title('SMTP settings saved')
            ->body($this->smtp_enabled ? 'Database SMTP settings are now active.' : 'SMTP settings saved (using .env fallback).')
            ->success()
            ->send();
    }

    public function sendTestEmail(): void
    {
        $this->validate([
            'test_email_to' => ['required', 'email'],
        ]);

        app(MailConfigService::class)->applyRuntimeConfig([
            'smtp_mailer' => $this->smtp_mailer,
            'smtp_host' => $this->smtp_host,
            'smtp_port' => $this->smtp_port,
            'smtp_encryption' => $this->smtp_encryption,
            'smtp_username' => $this->smtp_username,
            'smtp_password' => $this->smtp_password,
            'smtp_from_address' => $this->smtp_from_address,
            'smtp_from_name' => $this->smtp_from_name,
        ]);

        try {
            Mail::raw(
                'Hello! This is a test email from Mamabari Admin confirming your SMTP configuration is working.',
                function ($message): void {
                    $message->to($this->test_email_to)->subject('Mamabari SMTP Test Email');
                },
            );

            Notification::make()
                ->title('Test email sent!')
                ->body("Delivered to {$this->test_email_to}.")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Email test failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}

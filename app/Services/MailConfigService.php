<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class MailConfigService
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'smtp_enabled' => false,
            'smtp_mailer' => 'smtp',
            'smtp_host' => '',
            'smtp_port' => '587',
            'smtp_encryption' => 'tls',
            'smtp_username' => '',
            'smtp_password' => '',
            'smtp_from_address' => 'orders@mamabari.co.uk',
            'smtp_from_name' => 'Mamabari UK',
            'admin_alert_email' => '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        $values = [];
        foreach ($this->defaults() as $key => $default) {
            $raw = $this->settings->get($key, $default);

            if ($key === 'smtp_password' && is_string($raw) && str_starts_with($raw, 'enc:')) {
                try {
                    $raw = Crypt::decryptString(substr($raw, 4));
                } catch (Throwable) {
                    $raw = '';
                }
            }

            $values[$key] = $raw;
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveSettings(array $data): void
    {
        foreach ($this->defaults() as $key => $default) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            if (is_bool($default)) {
                $this->settings->set($key, (bool) $data[$key], 'mail');
            } elseif ($key === 'smtp_password') {
                $password = (string) $data[$key];
                $stored = $password !== '' ? 'enc:'.Crypt::encryptString($password) : '';
                $this->settings->set($key, $stored, 'mail');
            } else {
                $this->settings->set($key, trim((string) $data[$key]), 'mail');
            }
        }

        $this->applyRuntimeConfig();
    }

    /**
     * Apply DB-stored SMTP configuration to Laravel's runtime mail config when enabled.
     *
     * @param  array<string, mixed>|null  $override
     */
    public function applyRuntimeConfig(?array $override = null): void
    {
        try {
            $cfg = $override ?? $this->getSettings();
            if ($override === null && ! (bool) $cfg['smtp_enabled']) {
                return;
            }

            $mailer = (string) ($cfg['smtp_mailer'] ?? 'smtp');
            Config::set('mail.default', $mailer);

            if ($mailer === 'smtp' && trim((string) ($cfg['smtp_host'] ?? '')) !== '') {
                $encryption = (string) ($cfg['smtp_encryption'] ?? 'tls');
                Config::set('mail.mailers.smtp.host', trim((string) $cfg['smtp_host']));
                Config::set('mail.mailers.smtp.port', (int) ($cfg['smtp_port'] ?? 587));
                Config::set('mail.mailers.smtp.encryption', $encryption === 'none' ? null : $encryption);
                Config::set('mail.mailers.smtp.username', trim((string) ($cfg['smtp_username'] ?? '')) ?: null);
                Config::set('mail.mailers.smtp.password', (string) ($cfg['smtp_password'] ?? '') ?: null);
            }

            $fromAddress = trim((string) ($cfg['smtp_from_address'] ?? ''));
            if ($fromAddress !== '') {
                Config::set('mail.from.address', $fromAddress);
            }

            $fromName = trim((string) ($cfg['smtp_from_name'] ?? ''));
            if ($fromName !== '') {
                Config::set('mail.from.name', $fromName);
            }
        } catch (Throwable) {
            // Never block application boot if DB is temporarily unavailable
        }
    }
}

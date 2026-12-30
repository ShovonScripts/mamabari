<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\ShippingMethod;
use App\Services\SettingsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class StoreSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Store Settings';

    protected static ?string $title = 'General & Store Settings';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.pages.store-settings';

    public string $activeTab = 'general';

    // A. General Settings
    public string $store_name = 'Mamabari';

    public string $store_logo = '';

    public string $store_favicon = '';

    public string $store_description = '';

    public string $contact_email = 'hello@mamabari.co.uk';

    public string $support_email = 'support@mamabari.co.uk';

    public string $store_phone = '';

    public string $store_address = '14 Brick Lane, London, E1 6RF, United Kingdom';

    public string $store_country = 'United Kingdom';

    public string $store_currency = 'GBP';

    public string $store_timezone = 'Europe/London';

    public string $date_format = 'd/m/Y';

    // B. Business & Legal
    public string $store_legal_name = 'Mamabari Ltd';

    public string $company_registration_number = '';

    public string $vat_number = '';

    public string $registered_business_address = '';

    public string $business_contact_info = '';

    // C. Storefront Settings
    public bool $announcement_bar_enabled = true;

    public string $announcement_bar_text = 'Free UK delivery on orders over £60 · Dispatched from London';

    public string $free_shipping_threshold_gbp = '60.00';

    public string $default_shipping_method_id = '';

    public bool $store_maintenance_mode = false;

    public bool $store_accepting_orders = true;

    // D. Social Media Settings
    public string $social_facebook_url = '';

    public string $social_instagram_url = '';

    public string $social_tiktok_url = '';

    public string $social_youtube_url = '';

    public string $social_pinterest_url = '';

    public string $social_whatsapp = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasRole('super_admin') || $user->can('manage_settings'));
    }

    public function mount(): void
    {
        $settings = app(SettingsService::class);

        $this->store_name = (string) $settings->get('store_name', 'Mamabari');
        $this->store_logo = (string) $settings->get('store_logo', '');
        $this->store_favicon = (string) $settings->get('store_favicon', '/favicon.svg');
        $this->store_description = (string) $settings->get('store_description', '');
        $this->contact_email = (string) $settings->get('contact_email', 'hello@mamabari.co.uk');
        $this->support_email = (string) $settings->get('support_email', 'support@mamabari.co.uk');
        $this->store_phone = (string) $settings->get('store_phone', '');
        $this->store_address = (string) $settings->get('store_address', '14 Brick Lane, London, E1 6RF, United Kingdom');
        $this->store_country = (string) $settings->get('store_country', 'United Kingdom');
        $this->store_currency = (string) $settings->get('store_currency', 'GBP');
        $this->store_timezone = (string) $settings->get('store_timezone', 'Europe/London');
        $this->date_format = (string) $settings->get('date_format', 'd/m/Y');

        $this->store_legal_name = (string) $settings->get('store_legal_name', 'Mamabari Ltd');
        $this->company_registration_number = (string) $settings->get('company_registration_number', '');
        $this->vat_number = (string) $settings->get('vat_number', '');
        $this->registered_business_address = (string) $settings->get('registered_business_address', '');
        $this->business_contact_info = (string) $settings->get('business_contact_info', '');

        $this->announcement_bar_enabled = (bool) $settings->get('announcement_bar_enabled', true);
        $this->announcement_bar_text = (string) $settings->get('announcement_bar_text', 'Free UK delivery on orders over £60 · Dispatched from London');
        $thresholdPence = $settings->get('free_shipping_threshold_pence', 6000);
        $this->free_shipping_threshold_gbp = number_format((is_numeric($thresholdPence) ? (int) $thresholdPence : 6000) / 100, 2, '.', '');
        $this->default_shipping_method_id = (string) $settings->get('default_shipping_method_id', '');
        $this->store_maintenance_mode = (bool) $settings->get('store_maintenance_mode', false);
        $this->store_accepting_orders = (bool) $settings->get('store_accepting_orders', true);

        $this->social_facebook_url = (string) $settings->get('social_facebook_url', '');
        $this->social_instagram_url = (string) $settings->get('social_instagram_url', '');
        $this->social_tiktok_url = (string) $settings->get('social_tiktok_url', '');
        $this->social_youtube_url = (string) $settings->get('social_youtube_url', '');
        $this->social_pinterest_url = (string) $settings->get('social_pinterest_url', '');
        $this->social_whatsapp = (string) $settings->get('social_whatsapp', '');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['general', 'legal', 'storefront', 'social'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->validate([
            'store_name' => ['required', 'string', 'max:120'],
            'store_logo' => ['nullable', 'string', 'max:255'],
            'store_favicon' => ['nullable', 'string', 'max:255'],
            'store_description' => ['nullable', 'string', 'max:500'],
            'contact_email' => ['required', 'email', 'max:191'],
            'support_email' => ['required', 'email', 'max:191'],
            'store_phone' => ['nullable', 'string', 'max:40'],
            'store_address' => ['nullable', 'string', 'max:320'],
            'store_country' => ['required', 'string', 'max:80'],
            'store_currency' => ['required', 'in:GBP'],
            'store_timezone' => ['required', 'string', 'max:64'],
            'date_format' => ['required', 'in:d/m/Y,j M Y,Y-m-d'],
            'store_legal_name' => ['required', 'string', 'max:191'],
            'company_registration_number' => ['nullable', 'string', 'max:40'],
            'vat_number' => ['nullable', 'string', 'max:40'],
            'registered_business_address' => ['nullable', 'string', 'max:320'],
            'business_contact_info' => ['nullable', 'string', 'max:320'],
            'announcement_bar_text' => ['nullable', 'string', 'max:255'],
            'free_shipping_threshold_gbp' => ['required', 'numeric', 'min:0'],
            'social_facebook_url' => ['nullable', 'url', 'max:255'],
            'social_instagram_url' => ['nullable', 'url', 'max:255'],
            'social_tiktok_url' => ['nullable', 'url', 'max:255'],
            'social_youtube_url' => ['nullable', 'url', 'max:255'],
            'social_pinterest_url' => ['nullable', 'url', 'max:255'],
            'social_whatsapp' => ['nullable', 'string', 'max:40'],
        ]);

        $settings = app(SettingsService::class);
        $thresholdPence = (int) round(((float) $this->free_shipping_threshold_gbp) * 100);

        $map = [
            'general' => [
                'store_name' => trim($this->store_name),
                'store_logo' => trim($this->store_logo),
                'store_favicon' => trim($this->store_favicon),
                'store_description' => trim($this->store_description),
                'contact_email' => trim($this->contact_email),
                'support_email' => trim($this->support_email),
                'store_phone' => trim($this->store_phone),
                'store_address' => trim($this->store_address),
                'store_country' => trim($this->store_country),
                'store_currency' => $this->store_currency,
                'store_timezone' => trim($this->store_timezone),
                'date_format' => $this->date_format,
            ],
            'legal' => [
                'store_legal_name' => trim($this->store_legal_name),
                'company_registration_number' => trim($this->company_registration_number),
                'vat_number' => trim($this->vat_number),
                'registered_business_address' => trim($this->registered_business_address),
                'business_contact_info' => trim($this->business_contact_info),
            ],
            'storefront' => [
                'announcement_bar_enabled' => $this->announcement_bar_enabled,
                'announcement_bar_text' => trim($this->announcement_bar_text),
                'free_shipping_threshold_pence' => $thresholdPence,
                'default_shipping_method_id' => trim($this->default_shipping_method_id),
                'store_maintenance_mode' => $this->store_maintenance_mode,
                'store_accepting_orders' => $this->store_accepting_orders,
            ],
            'social' => [
                'social_facebook_url' => trim($this->social_facebook_url),
                'social_instagram_url' => trim($this->social_instagram_url),
                'social_tiktok_url' => trim($this->social_tiktok_url),
                'social_youtube_url' => trim($this->social_youtube_url),
                'social_pinterest_url' => trim($this->social_pinterest_url),
                'social_whatsapp' => trim($this->social_whatsapp),
            ],
        ];

        foreach ($map as $group => $items) {
            foreach ($items as $key => $value) {
                $settings->set($key, $value, $group);
            }
        }

        activity('settings')
            ->causedBy(auth()->user())
            ->withProperties(['section' => $this->activeTab])
            ->log('Store settings updated');

        Notification::make()
            ->title('Store settings saved')
            ->body('Changes are now live across Mamabari.')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'shippingMethods' => ShippingMethod::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }
}

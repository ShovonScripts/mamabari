<x-filament-panels::page>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;">
        @foreach ([
            'general' => 'General Settings',
            'legal' => 'Business & Legal',
            'storefront' => 'Storefront',
            'social' => 'Social Media',
        ] as $key => $label)
            <button
                type="button"
                wire:click="setTab('{{ $key }}')"
                style="padding:8px 16px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;border:1px solid {{ $activeTab === $key ? '#0B5D3B' : '#E3D5BE' }};background:{{ $activeTab === $key ? '#0B5D3B' : '#FFFDF8' }};color:{{ $activeTab === $key ? '#ffffff' : '#1C1917' }};"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>

    <form wire:submit="save" style="background:#FFFDF8;border:1px solid #E3D5BE;border-radius:12px;padding:24px;">
        @if ($activeTab === 'general')
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;">
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Store Name *</label>
                    <input type="text" wire:model="store_name" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                    @error('store_name') <p style="color:#B92B27;font-size:12px;margin-top:4px;">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Contact Email *</label>
                    <input type="email" wire:model="contact_email" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                    @error('contact_email') <p style="color:#B92B27;font-size:12px;margin-top:4px;">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Support Email *</label>
                    <input type="email" wire:model="support_email" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                    @error('support_email') <p style="color:#B92B27;font-size:12px;margin-top:4px;">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Contact Phone</label>
                    <input type="text" wire:model="store_phone" placeholder="+44 20 7946 0000" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Store Logo Path / URL</label>
                    <input type="text" wire:model="store_logo" placeholder="/images/logo.svg" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Favicon Path / URL</label>
                    <input type="text" wire:model="store_favicon" placeholder="/favicon.svg" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Country</label>
                    <input type="text" wire:model="store_country" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Currency</label>
                    <select wire:model="store_currency" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;">
                        <option value="GBP">GBP (£) — British Pound</option>
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Timezone</label>
                    <input type="text" wire:model="store_timezone" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Date Format</label>
                    <select wire:model="date_format" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;">
                        <option value="d/m/Y">DD/MM/YYYY (UK standard)</option>
                        <option value="j M Y">20 Dec 2026</option>
                        <option value="Y-m-d">YYYY-MM-DD</option>
                    </select>
                </div>
                <div style="grid-column:1/-1;">
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Business Address</label>
                    <textarea wire:model="store_address" rows="2" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;"></textarea>
                </div>
                <div style="grid-column:1/-1;">
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Store Description</label>
                    <textarea wire:model="store_description" rows="2" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;"></textarea>
                </div>
            </div>
        @elseif ($activeTab === 'legal')
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;">
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Legal Business Name *</label>
                    <input type="text" wire:model="store_legal_name" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                    @error('store_legal_name') <p style="color:#B92B27;font-size:12px;margin-top:4px;">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Companies House Number</label>
                    <input type="text" wire:model="company_registration_number" placeholder="e.g. 12345678" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">UK VAT Registration Number</label>
                    <input type="text" wire:model="vat_number" placeholder="e.g. GB 123 4567 89" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                </div>
                <div style="grid-column:1/-1;">
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Registered Business Address (printed on VAT invoices)</label>
                    <textarea wire:model="registered_business_address" rows="2" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;"></textarea>
                </div>
                <div style="grid-column:1/-1;">
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Additional Business Contact Info</label>
                    <textarea wire:model="business_contact_info" rows="2" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;"></textarea>
                </div>
            </div>
        @elseif ($activeTab === 'storefront')
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;">
                <div style="grid-column:1/-1;display:flex;align-items:center;gap:10px;">
                    <input id="ann_enabled" type="checkbox" wire:model="announcement_bar_enabled" />
                    <label for="ann_enabled" style="font-size:13px;font-weight:600;">Enable top announcement bar</label>
                </div>
                <div style="grid-column:1/-1;">
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Announcement Bar Text</label>
                    <input type="text" wire:model="announcement_bar_text" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Free UK Delivery Threshold (£) *</label>
                    <input type="number" step="0.01" min="0" wire:model="free_shipping_threshold_gbp" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                    @error('free_shipping_threshold_gbp') <p style="color:#B92B27;font-size:12px;margin-top:4px;">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Default Delivery Method</label>
                    <select wire:model="default_shipping_method_id" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;">
                        <option value="">Automatic (first matching method)</option>
                        @foreach ($shippingMethods as $method)
                            <option value="{{ $method->id }}">{{ $method->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <input id="accept_orders" type="checkbox" wire:model="store_accepting_orders" />
                    <label for="accept_orders" style="font-size:13px;font-weight:600;">Store accepting orders</label>
                </div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <input id="maint_mode" type="checkbox" wire:model="store_maintenance_mode" />
                    <label for="maint_mode" style="font-size:13px;font-weight:600;">Maintenance mode flag</label>
                </div>
            </div>
        @elseif ($activeTab === 'social')
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;">
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Facebook URL</label>
                    <input type="url" wire:model="social_facebook_url" placeholder="https://facebook.com/..." style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                    @error('social_facebook_url') <p style="color:#B92B27;font-size:12px;margin-top:4px;">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Instagram URL</label>
                    <input type="url" wire:model="social_instagram_url" placeholder="https://instagram.com/..." style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">TikTok URL</label>
                    <input type="url" wire:model="social_tiktok_url" placeholder="https://tiktok.com/@..." style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">YouTube URL</label>
                    <input type="url" wire:model="social_youtube_url" placeholder="https://youtube.com/@..." style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">Pinterest URL</label>
                    <input type="url" wire:model="social_pinterest_url" placeholder="https://pinterest.com/..." style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                </div>
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px;">WhatsApp Contact</label>
                    <input type="text" wire:model="social_whatsapp" placeholder="+44 7700 900000" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;" />
                </div>
            </div>
        @endif

        <div style="margin-top:24px;padding-top:16px;border-top:1px solid #E3D5BE;">
            <button type="submit" style="background:#0B5D3B;color:#ffffff;padding:10px 22px;border-radius:8px;font-size:14px;font-weight:600;border:none;cursor:pointer;">
                Save Settings
            </button>
        </div>
    </form>
</x-filament-panels::page>

<x-filament-panels::page>
    <div class="mb-seo">
        {{-- Tabs --}}
        <div class="mb-seo-tabs" role="tablist" aria-label="Notification integration tabs">
            <button
                type="button"
                role="tab"
                aria-selected="{{ $activeTab === 'telegram' ? 'true' : 'false' }}"
                wire:click="setTab('telegram')"
                class="mb-seo-tab {{ $activeTab === 'telegram' ? 'is-active' : '' }}"
            >
                Telegram Bot Alerts
            </button>
            <button
                type="button"
                role="tab"
                aria-selected="{{ $activeTab === 'smtp' ? 'true' : 'false' }}"
                wire:click="setTab('smtp')"
                class="mb-seo-tab {{ $activeTab === 'smtp' ? 'is-active' : '' }}"
            >
                SMTP / Email Settings
            </button>
        </div>

        {{-- TAB 1: TELEGRAM --}}
        @if ($activeTab === 'telegram')
            <form wire:submit="saveTelegram" class="mb-seo-card mb-seo-form">
                <div class="mb-seo-section-head">
                    <h3>Telegram Order Notification Bot</h3>
                    <span class="mb-seo-type {{ $telegram_enabled ? 'mb-type-product' : 'mb-type-page' }}">
                        {{ $telegram_enabled ? 'Active' : 'Disabled' }}
                    </span>
                </div>

                <label class="mb-seo-toggle-row">
                    <input type="checkbox" wire:model.live="telegram_enabled" />
                    <span>
                        <strong>Enable Telegram Order Notifications</strong>
                        <small>Automatically send instant formatted alerts to your Telegram chat or staff group when orders arrive.</small>
                    </span>
                </label>

                <div class="mb-seo-grid-2">
                    <div class="mb-seo-field">
                        <label for="telegram_bot_token">Bot Token</label>
                        <input
                            id="telegram_bot_token"
                            type="password"
                            wire:model="telegram_bot_token"
                            placeholder="123456789:ABCdefGHIjklMNOpqrsTUVwxyz"
                            class="mb-seo-input mb-seo-mono"
                            autocomplete="off"
                        />
                        @error('telegram_bot_token') <div class="mb-seo-err">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-seo-field">
                        <label for="telegram_chat_id">Chat ID / Group ID</label>
                        <input
                            id="telegram_chat_id"
                            type="text"
                            wire:model="telegram_chat_id"
                            placeholder="-1001234567890 or 987654321"
                            class="mb-seo-input mb-seo-mono"
                        />
                        @error('telegram_chat_id') <div class="mb-seo-err">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mb-seo-checks" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                    <label class="mb-seo-toggle-row">
                        <input type="checkbox" wire:model="telegram_notify_new_order" />
                        <span>
                            <strong>New Order Placed</strong>
                            <small>Alert immediately at checkout with customer, postcode &amp; total.</small>
                        </span>
                    </label>
                    <label class="mb-seo-toggle-row">
                        <input type="checkbox" wire:model="telegram_notify_payment_paid" />
                        <span>
                            <strong>Payment Confirmed</strong>
                            <small>Alert when Stripe confirms payment is succeeded.</small>
                        </span>
                    </label>
                </div>

                <div class="mb-seo-alert" style="margin-top: 0.25rem;">
                    <strong>Quick Setup:</strong>
                    1) Open <code>@BotFather</code> in Telegram → send <code>/newbot</code> → copy the Bot Token.
                    2) Send a message to your new bot (or add it to your staff group).
                    3) Get your Chat ID using <code>@userinfobot</code> or <code>https://api.telegram.org/bot&lt;TOKEN&gt;/getUpdates</code>.
                </div>

                <div class="mb-seo-actions" style="gap: 0.65rem; flex-wrap: wrap;">
                    <button type="button" wire:click="sendTestTelegram" wire:loading.attr="disabled" class="mb-seo-edit-btn">
                        Send Test Message
                    </button>
                    <button type="submit" wire:loading.attr="disabled" class="mb-seo-save-btn">
                        Save Telegram Settings
                    </button>
                </div>
            </form>
        @endif

        {{-- TAB 2: SMTP / EMAIL --}}
        @if ($activeTab === 'smtp')
            <form wire:submit="saveSmtp" class="mb-seo-card mb-seo-form">
                <div class="mb-seo-section-head">
                    <h3>SMTP / Transactional Email Configuration</h3>
                    <span class="mb-seo-type {{ $smtp_enabled ? 'mb-type-product' : 'mb-type-page' }}">
                        {{ $smtp_enabled ? 'DB Override Active' : 'Using .env Defaults' }}
                    </span>
                </div>

                <label class="mb-seo-toggle-row">
                    <input type="checkbox" wire:model.live="smtp_enabled" />
                    <span>
                        <strong>Use Database SMTP Settings</strong>
                        <small>Override <code>.env</code> mail settings directly from the admin panel without redeploying.</small>
                    </span>
                </label>

                <div class="mb-seo-grid-2">
                    <div class="mb-seo-field">
                        <label for="smtp_mailer">Mail Driver</label>
                        <select id="smtp_mailer" wire:model="smtp_mailer" class="mb-seo-input">
                            <option value="smtp">SMTP (Production / Gmail / Brevo / Postmark)</option>
                            <option value="log">Log file (Local testing only)</option>
                        </select>
                    </div>

                    <div class="mb-seo-field">
                        <label for="smtp_encryption">Encryption</label>
                        <select id="smtp_encryption" wire:model="smtp_encryption" class="mb-seo-input">
                            <option value="tls">TLS (Recommended — Port 587)</option>
                            <option value="ssl">SSL (Port 465)</option>
                            <option value="none">None</option>
                        </select>
                    </div>

                    <div class="mb-seo-field">
                        <label for="smtp_host">SMTP Host</label>
                        <input id="smtp_host" type="text" wire:model="smtp_host" placeholder="smtp.gmail.com" class="mb-seo-input" />
                    </div>

                    <div class="mb-seo-field">
                        <label for="smtp_port">SMTP Port</label>
                        <input id="smtp_port" type="text" wire:model="smtp_port" placeholder="587" class="mb-seo-input" />
                    </div>

                    <div class="mb-seo-field">
                        <label for="smtp_username">SMTP Username</label>
                        <input id="smtp_username" type="text" wire:model="smtp_username" placeholder="your@email.com" class="mb-seo-input" autocomplete="off" />
                    </div>

                    <div class="mb-seo-field">
                        <label for="smtp_password">SMTP Password / App Password</label>
                        <input id="smtp_password" type="password" wire:model="smtp_password" placeholder="••••••••••••" class="mb-seo-input" autocomplete="off" />
                    </div>

                    <div class="mb-seo-field">
                        <label for="smtp_from_address">From Email Address</label>
                        <input id="smtp_from_address" type="email" wire:model="smtp_from_address" placeholder="orders@mamabari.co.uk" class="mb-seo-input" />
                        @error('smtp_from_address') <div class="mb-seo-err">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-seo-field">
                        <label for="smtp_from_name">From Name</label>
                        <input id="smtp_from_name" type="text" wire:model="smtp_from_name" placeholder="Mamabari UK" class="mb-seo-input" />
                        @error('smtp_from_name') <div class="mb-seo-err">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-seo-field">
                        <label for="admin_alert_email">Admin Order Alert Email</label>
                        <input id="admin_alert_email" type="email" wire:model="admin_alert_email" placeholder="owner@mamabari.co.uk" class="mb-seo-input" />
                        @error('admin_alert_email') <div class="mb-seo-err">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-seo-field">
                        <label for="test_email_to">Send Test Email To</label>
                        <input id="test_email_to" type="email" wire:model="test_email_to" placeholder="you@example.com" class="mb-seo-input" />
                        @error('test_email_to') <div class="mb-seo-err">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mb-seo-actions" style="gap: 0.65rem; flex-wrap: wrap;">
                    <button type="button" wire:click="sendTestEmail" wire:loading.attr="disabled" class="mb-seo-edit-btn">
                        Send Test Email
                    </button>
                    <button type="submit" wire:loading.attr="disabled" class="mb-seo-save-btn">
                        Save SMTP Settings
                    </button>
                </div>
            </form>
        @endif
    </div>
</x-filament-panels::page>

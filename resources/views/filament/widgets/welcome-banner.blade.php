<x-filament-widgets::widget>
    <div class="mb-welcome" wire:poll.30s>
        <div class="mb-welcome-accent" aria-hidden="true"></div>
        <div class="mb-welcome-content">
            <div class="mb-welcome-left">
                <div class="mb-welcome-meta">
                    <span class="mb-live-badge">
                        <span class="mb-live-dot" aria-hidden="true"></span>
                        Live · UK Store
                    </span>
                    <span class="mb-meta-sep" aria-hidden="true">·</span>
                    <span class="mb-meta-text">{{ $dateLabel }}</span>
                    <span class="mb-meta-sep" aria-hidden="true">·</span>
                    <span class="mb-meta-bn">স্বাগতম</span>
                </div>

                <h2 class="mb-welcome-title">
                    {{ $greeting }}, {{ $userName }}
                </h2>

                <div class="mb-stat-chips">
                    <a href="/admin/orders" wire:navigate class="mb-chip">
                        <span class="mb-chip-val mb-chip-warn">{{ $toDispatch }}</span>
                        <span class="mb-chip-lbl">To dispatch</span>
                    </a>
                    <a href="/admin/order-returns" wire:navigate class="mb-chip">
                        <span class="mb-chip-val mb-chip-danger">{{ $openReturns }}</span>
                        <span class="mb-chip-lbl">Open returns</span>
                    </a>
                    <a href="/admin/reviews" wire:navigate class="mb-chip">
                        <span class="mb-chip-val mb-chip-gold">{{ $pendingReviews }}</span>
                        <span class="mb-chip-lbl">Pending reviews</span>
                    </a>
                    <a href="/admin/products" wire:navigate class="mb-chip">
                        <span class="mb-chip-val mb-chip-neutral">{{ $lowStock }}</span>
                        <span class="mb-chip-lbl">Low stock</span>
                    </a>
                </div>
            </div>

            <div class="mb-welcome-actions">
                <a href="/admin/products/create" wire:navigate class="mb-btn mb-btn-primary">
                    <svg class="mb-btn-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                    </svg>
                    Add Product
                </a>
                <a href="/admin/orders" wire:navigate class="mb-btn mb-btn-secondary">
                    Orders
                </a>
                <a href="/admin/reports" wire:navigate class="mb-btn mb-btn-secondary">
                    Reports
                </a>
                <a href="/" target="_blank" rel="noopener noreferrer" class="mb-btn mb-btn-ghost">
                    Storefront
                    <svg class="mb-btn-icon-sm" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M4.25 5.5a.75.75 0 0 0-.75.75v8.5c0 .414.336.75.75.75h8.5a.75.75 0 0 0 .75-.75v-4a.75.75 0 0 1 1.5 0v4A2.25 2.25 0 0 1 12.75 17h-8.5A2.25 2.25 0 0 1 2 14.75v-8.5A2.25 2.25 0 0 1 4.25 4h5a.75.75 0 0 1 0 1.5h-5Z" clip-rule="evenodd" />
                        <path fill-rule="evenodd" d="M6.194 12.753a.75.75 0 0 0 1.06.053L16.5 4.44v2.81a.75.75 0 0 0 1.5 0v-4.5a.75.75 0 0 0-.75-.75h-4.5a.75.75 0 0 0 0 1.5h2.553l-9.056 8.194a.75.75 0 0 0-.053 1.06Z" clip-rule="evenodd" />
                    </svg>
                </a>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>

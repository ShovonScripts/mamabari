<x-filament-widgets::widget>
    <div class="mb-welcome-banner" wire:poll.30s>
        <div class="mb-welcome-inner px-6 py-6 sm:px-8 sm:py-7">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5 text-xs font-medium text-[#F3E7D3]">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-0.5 text-[#E8C56E]">
                            <span class="mb-live-dot" aria-hidden="true"></span>
                            Live · UK Store
                        </span>
                        <span>{{ $dateLabel }}</span>
                        <span aria-hidden="true">·</span>
                        <span>স্বাগতম</span>
                    </div>

                    <h2 class="mt-2.5 font-serif text-2xl font-semibold tracking-tight text-[#FFFDF8] sm:text-3xl">
                        {{ $greeting }}, {{ $userName }}
                    </h2>

                    <p class="mt-1.5 text-sm text-[#F3E7D3]">
                        <strong class="text-[#F2B705]">{{ $toDispatch }}</strong> to dispatch
                        · <strong class="text-[#F2B705]">{{ $openReturns }}</strong> open returns
                        · <strong class="text-[#F2B705]">{{ $pendingReviews }}</strong> pending reviews
                        · <strong class="text-[#F2B705]">{{ $lowStock }}</strong> low stock
                    </p>
                </div>

                <div class="flex flex-wrap gap-2.5">
                    <a href="/admin/products/create" class="mb-quick-pill mb-pill-gold">
                        + Add Product
                    </a>
                    <a href="/admin/orders" class="mb-quick-pill mb-pill-ghost">
                        Orders
                    </a>
                    <a href="/admin/reports" class="mb-quick-pill mb-pill-ghost">
                        Reports &amp; CSV
                    </a>
                    <a href="/" target="_blank" rel="noopener noreferrer" class="mb-quick-pill mb-pill-ghost">
                        Storefront ↗
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>

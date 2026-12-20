<x-filament-panels::page>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Reporting period: <strong>{{ $fromLabel }}</strong> – <strong>{{ $toLabel }}</strong>
            </p>
            <select
                wire:model.live="period"
                class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white"
            >
                <option value="7d">Last 7 days</option>
                <option value="30d">Last 30 days</option>
                <option value="90d">Last 90 days</option>
                <option value="year">This year</option>
            </select>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-filament::section>
                <div class="text-xs font-medium text-gray-500">Revenue</div>
                <div class="mt-1 text-2xl font-semibold">{{ \App\Support\Money::ofPence($sales['revenue_pence'])->format() }}</div>
                <div class="text-xs text-gray-500">{{ $sales['orders_count'] }} paid orders</div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-xs font-medium text-gray-500">Average Order Value</div>
                <div class="mt-1 text-2xl font-semibold">{{ \App\Support\Money::ofPence($sales['average_order_value_pence'])->format() }}</div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-xs font-medium text-gray-500">VAT Included</div>
                <div class="mt-1 text-2xl font-semibold">{{ \App\Support\Money::ofPence($sales['vat_pence'])->format() }}</div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-xs font-medium text-gray-500">Stock Retail Valuation</div>
                <div class="mt-1 text-2xl font-semibold">{{ \App\Support\Money::ofPence($stock['retail_value_pence'])->format() }}</div>
                <div class="text-xs text-gray-500">{{ $stock['total_units'] }} units · {{ $stock['low_stock_count'] }} low</div>
            </x-filament::section>
        </div>

        <x-filament::section heading="VAT Breakdown">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b text-gray-500">
                        <th class="py-2">Rate</th>
                        <th class="py-2">Gross Total</th>
                        <th class="py-2">Included VAT</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vat as $row)
                        <tr class="border-b last:border-0">
                            <td class="py-2">{{ number_format(((int) $row->tax_rate_bps) / 100, 0) }}%</td>
                            <td class="py-2">{{ \App\Support\Money::ofPence((int) $row->total_gross_pence)->format() }}</td>
                            <td class="py-2">{{ \App\Support\Money::ofPence((int) $row->total_vat_pence)->format() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-gray-500">No sales in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        <x-filament::section heading="Top Products">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b text-gray-500">
                        <th class="py-2">Product</th>
                        <th class="py-2">SKU</th>
                        <th class="py-2">Units Sold</th>
                        <th class="py-2">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topProducts as $item)
                        <tr class="border-b last:border-0">
                            <td class="py-2">{{ $item->name }}</td>
                            <td class="py-2">{{ $item->sku ?? '—' }}</td>
                            <td class="py-2">{{ $item->units_sold }}</td>
                            <td class="py-2">{{ \App\Support\Money::ofPence((int) $item->revenue_pence)->format() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-gray-500">No product sales yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>

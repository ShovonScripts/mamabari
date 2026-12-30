<x-filament-panels::page>
    <div class="mb-rep">
        {{-- Period Toolbar --}}
        <div class="mb-rep-toolbar">
            <div class="mb-rep-period-meta">
                <span class="mb-rep-period-title">{{ $periodLabel }}</span>
                <span class="mb-rep-period-range">{{ $fromLabel }} – {{ $toLabel }}</span>
                <span class="mb-rep-loading" wire:loading wire:target="setPeriod">Updating…</span>
            </div>

            <div class="mb-rep-pills" role="tablist" aria-label="Reporting period">
                <button type="button" wire:click="setPeriod('7d')" class="mb-rep-pill {{ $period === '7d' ? 'is-active' : '' }}">7 days</button>
                <button type="button" wire:click="setPeriod('30d')" class="mb-rep-pill {{ $period === '30d' ? 'is-active' : '' }}">30 days</button>
                <button type="button" wire:click="setPeriod('90d')" class="mb-rep-pill {{ $period === '90d' ? 'is-active' : '' }}">90 days</button>
                <button type="button" wire:click="setPeriod('year')" class="mb-rep-pill {{ $period === 'year' ? 'is-active' : '' }}">This year</button>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="mb-rep-kpis">
            <div class="mb-rep-kpi is-green">
                <div class="mb-rep-kpi-label">Gross Revenue</div>
                <div class="mb-rep-kpi-value">{{ \App\Support\Money::ofPence($sales['revenue_pence'])->format() }}</div>
                <div class="mb-rep-kpi-sub">
                    <strong>{{ $sales['orders_count'] }}</strong> paid {{ $sales['orders_count'] === 1 ? 'order' : 'orders' }}
                    · Net {{ \App\Support\Money::ofPence($netSalesPence)->format() }}
                </div>
            </div>

            <div class="mb-rep-kpi is-gold">
                <div class="mb-rep-kpi-label">Average Order Value</div>
                <div class="mb-rep-kpi-value">{{ \App\Support\Money::ofPence($sales['average_order_value_pence'])->format() }}</div>
                <div class="mb-rep-kpi-sub">
                    Discounts given: {{ \App\Support\Money::ofPence($sales['discount_pence'])->format() }}
                </div>
            </div>

            <div class="mb-rep-kpi is-indigo">
                <div class="mb-rep-kpi-label">UK VAT Included</div>
                <div class="mb-rep-kpi-value">{{ \App\Support\Money::ofPence($sales['vat_pence'])->format() }}</div>
                <div class="mb-rep-kpi-sub">
                    Shipping collected: {{ \App\Support\Money::ofPence($sales['shipping_pence'])->format() }}
                </div>
            </div>

            <div class="mb-rep-kpi is-warn">
                <div class="mb-rep-kpi-label">Stock Retail Value</div>
                <div class="mb-rep-kpi-value">{{ \App\Support\Money::ofPence($stock['retail_value_pence'])->format() }}</div>
                <div class="mb-rep-kpi-sub">
                    <strong>{{ $stock['total_units'] }}</strong> units ·
                    <span class="{{ $stock['low_stock_count'] > 0 ? 'mb-rep-text-warn' : '' }}">{{ $stock['low_stock_count'] }} low</span> ·
                    <span class="{{ $stock['out_of_stock_count'] > 0 ? 'mb-rep-text-danger' : '' }}">{{ $stock['out_of_stock_count'] }} out</span>
                </div>
            </div>
        </div>

        {{-- Revenue Composition Bar --}}
        @php
            $revBase = max(1, (int) $sales['revenue_pence']);
            $netPct = round(($netSalesPence / $revBase) * 100);
            $vatPct = round(($sales['vat_pence'] / $revBase) * 100);
            $shipPct = round(($sales['shipping_pence'] / $revBase) * 100);
        @endphp
        <div class="mb-rep-card">
            <div class="mb-rep-card-head">
                <div>
                    <h3>Revenue Breakdown</h3>
                    <p>Composition of paid orders for {{ strtolower($periodLabel) }}</p>
                </div>
                <a href="/admin/orders" wire:navigate class="mb-rep-link">View Orders →</a>
            </div>

            @if ($sales['revenue_pence'] > 0)
                <div class="mb-rep-stack-bar" aria-label="Revenue composition">
                    <div class="mb-seg-net" style="width: {{ $netPct }}%" title="Net sales: {{ $netPct }}%"></div>
                    <div class="mb-seg-vat" style="width: {{ $vatPct }}%" title="UK VAT: {{ $vatPct }}%"></div>
                    <div class="mb-seg-ship" style="width: {{ $shipPct }}%" title="Shipping: {{ $shipPct }}%"></div>
                </div>
                <div class="mb-rep-legend">
                    <span><i class="mb-dot mb-seg-net"></i> Net Sales: <strong>{{ \App\Support\Money::ofPence($netSalesPence)->format() }}</strong> ({{ $netPct }}%)</span>
                    <span><i class="mb-dot mb-seg-vat"></i> UK VAT: <strong>{{ \App\Support\Money::ofPence($sales['vat_pence'])->format() }}</strong> ({{ $vatPct }}%)</span>
                    <span><i class="mb-dot mb-seg-ship"></i> Shipping: <strong>{{ \App\Support\Money::ofPence($sales['shipping_pence'])->format() }}</strong> ({{ $shipPct }}%)</span>
                </div>
            @else
                <div class="mb-rep-empty-inline">
                    No paid orders recorded in this period yet. Revenue breakdown will appear automatically once orders are paid.
                </div>
            @endif
        </div>

        {{-- Two-Column Grid: VAT Breakdown & Coupon Usage --}}
        <div class="mb-rep-grid-2">
            <div class="mb-rep-card">
                <div class="mb-rep-card-head">
                    <div>
                        <h3>UK VAT Breakdown</h3>
                        <p>HMRC-ready summary by tax rate</p>
                    </div>
                </div>

                <div class="mb-rep-table-wrap">
                    <table class="mb-rep-table">
                        <thead>
                            <tr>
                                <th>VAT Rate</th>
                                <th class="mb-num">Gross</th>
                                <th class="mb-num">Net Ex-VAT</th>
                                <th class="mb-num">Included VAT</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($vat as $row)
                                @php
                                    $gross = (int) $row->total_gross_pence;
                                    $vatInc = (int) $row->total_vat_pence;
                                @endphp
                                <tr>
                                    <td><span class="mb-rep-badge">{{ number_format(((int) $row->tax_rate_bps) / 100, 0) }}%</span></td>
                                    <td class="mb-num">{{ \App\Support\Money::ofPence($gross)->format() }}</td>
                                    <td class="mb-num">{{ \App\Support\Money::ofPence($gross - $vatInc)->format() }}</td>
                                    <td class="mb-num"><strong>{{ \App\Support\Money::ofPence($vatInc)->format() }}</strong></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="mb-rep-td-empty">No VAT transactions in this period.</td></tr>
                            @endforelse
                        </tbody>
                        @if ($vat->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <td>Total</td>
                                    <td class="mb-num">{{ \App\Support\Money::ofPence($totalVatGross)->format() }}</td>
                                    <td class="mb-num">{{ \App\Support\Money::ofPence($totalVatGross - $totalVatIncluded)->format() }}</td>
                                    <td class="mb-num">{{ \App\Support\Money::ofPence($totalVatIncluded)->format() }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            <div class="mb-rep-card">
                <div class="mb-rep-card-head">
                    <div>
                        <h3>Voucher &amp; Offer Performance</h3>
                        <p>Active coupon redemptions across all orders</p>
                    </div>
                    <a href="/admin/coupons" wire:navigate class="mb-rep-link">Coupons →</a>
                </div>

                <div class="mb-rep-table-wrap">
                    <table class="mb-rep-table">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Type</th>
                                <th class="mb-num">Uses</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($coupons as $coupon)
                                <tr>
                                    <td><code class="mb-rep-code">{{ $coupon->code }}</code></td>
                                    <td>{{ ucfirst(str_replace('_', ' ', $coupon->type->value)) }}</td>
                                    <td class="mb-num">
                                        <strong>{{ $coupon->used_count }}</strong>
                                        @if ($coupon->usage_limit)
                                            <span class="mb-rep-muted">/ {{ $coupon->usage_limit }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="mb-rep-td-empty">No coupons have been redeemed yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Top Selling Products --}}
        <div class="mb-rep-card">
            <div class="mb-rep-card-head">
                <div>
                    <h3>Top Selling Products</h3>
                    <p>Best performing items by gross revenue (all paid orders)</p>
                </div>
                <a href="/admin/products" wire:navigate class="mb-rep-link">Manage Products →</a>
            </div>

            <div class="mb-rep-table-wrap">
                <table class="mb-rep-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Product</th>
                            <th>SKU</th>
                            <th class="mb-num">Units Sold</th>
                            <th class="mb-num">Revenue</th>
                            <th style="width: 180px;">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topProducts as $idx => $item)
                            @php
                                $rev = (int) $item->revenue_pence;
                                $sharePct = $maxProductRevenue > 0 ? round(($rev / $maxProductRevenue) * 100) : 0;
                            @endphp
                            <tr>
                                <td>
                                    <span class="mb-rep-rank {{ $idx === 0 ? 'is-gold' : ($idx === 1 ? 'is-silver' : '') }}">
                                        #{{ $idx + 1 }}
                                    </span>
                                </td>
                                <td><strong>{{ $item->name }}</strong></td>
                                <td><span class="mb-rep-muted">{{ $item->sku ?? '—' }}</span></td>
                                <td class="mb-num">{{ $item->units_sold }}</td>
                                <td class="mb-num"><strong>{{ \App\Support\Money::ofPence($rev)->format() }}</strong></td>
                                <td>
                                    <div class="mb-rep-bar-track">
                                        <div class="mb-rep-bar-fill" style="width: {{ $sharePct }}%"></div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="mb-rep-td-empty">No product sales recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Phase 3 Operational & Estimated Profit Insights --}}
        <div class="mb-rep-grid-2">
            <div class="mb-rep-card">
                <div class="mb-rep-card-head">
                    <div>
                        <h3>Estimated Gross Profit &amp; Refunds</h3>
                        <p>Estimated from products with a unit cost price configured (not net profit)</p>
                    </div>
                </div>
                <div style="display: grid; gap: 0.65rem; font-size: 0.875rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>Revenue Growth vs Prior Period</span>
                        <strong>{{ $sales['revenue_growth_pct'] !== null ? ($sales['revenue_growth_pct'] >= 0 ? '+' : '').$sales['revenue_growth_pct'].'%' : 'N/A' }}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Refunds Issued</span>
                        <strong>{{ \App\Support\Money::ofPence($sales['refunds_pence'])->format() }}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Expiring Stock (30 days, {{ $expiringStock['expiring_units'] }} units)</span>
                        <strong>{{ \App\Support\Money::ofPence($expiringStock['expiring_value_pence'])->format() }}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-top: 1px solid #e5e7eb; padding-top: 0.5rem;">
                        <span>Estimated Gross Profit ({{ $grossProfit['costed_items_count'] }} costed lines)</span>
                        <strong>{{ \App\Support\Money::ofPence($grossProfit['estimated_gross_profit_pence'])->format() }}</strong>
                    </div>
                </div>
            </div>

            <div class="mb-rep-card">
                <div class="mb-rep-card-head">
                    <div>
                        <h3>Category &amp; Brand Performance</h3>
                        <p>Revenue in {{ strtolower($periodLabel) }}</p>
                    </div>
                </div>
                <div class="mb-rep-table-wrap">
                    <table class="mb-rep-table">
                        <thead>
                            <tr>
                                <th>Category / Brand</th>
                                <th class="mb-num">Units</th>
                                <th class="mb-num">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categoryPerformance as $cat)
                                <tr>
                                    <td>Category: <strong>{{ $cat->category_name }}</strong></td>
                                    <td class="mb-num">{{ $cat->units_sold }}</td>
                                    <td class="mb-num">{{ \App\Support\Money::ofPence((int) $cat->revenue_pence)->format() }}</td>
                                </tr>
                            @endforeach
                            @foreach ($brandPerformance as $br)
                                <tr>
                                    <td>Brand: <strong>{{ $br->brand_name }}</strong></td>
                                    <td class="mb-num">{{ $br->units_sold }}</td>
                                    <td class="mb-num">{{ \App\Support\Money::ofPence((int) $br->revenue_pence)->format() }}</td>
                                </tr>
                            @endforeach
                            @if ($categoryPerformance->isEmpty() && $brandPerformance->isEmpty())
                                <tr><td colspan="3" class="mb-rep-td-empty">No category or brand sales recorded in this period.</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>

<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Refund;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * @return array{orders_count: int, revenue_pence: int, discount_pence: int, shipping_pence: int, vat_pence: int, refunds_pence: int, average_order_value_pence: int, revenue_growth_pct: ?float}
     */
    public function salesSummary(Carbon $from, Carbon $to): array
    {
        /** @var object{orders_count: int|string|null, revenue_pence: int|string|null, discount_pence: int|string|null, shipping_pence: int|string|null, vat_pence: int|string|null}|null $agg */
        $agg = DB::table('orders')
            ->whereNull('deleted_at')
            ->whereIn('payment_status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value])
            ->whereBetween('placed_at', [$from, $to])
            ->selectRaw('COUNT(*) as orders_count, COALESCE(SUM(total_pence), 0) as revenue_pence, COALESCE(SUM(discount_pence), 0) as discount_pence, COALESCE(SUM(shipping_pence), 0) as shipping_pence, COALESCE(SUM(tax_pence), 0) as vat_pence')
            ->first();

        $count = (int) ($agg->orders_count ?? 0);
        $revenue = (int) ($agg->revenue_pence ?? 0);
        $discount = (int) ($agg->discount_pence ?? 0);
        $shipping = (int) ($agg->shipping_pence ?? 0);
        $vat = (int) ($agg->vat_pence ?? 0);

        $refunds = (int) Refund::query()
            ->where('status', 'succeeded')
            ->whereBetween('created_at', [$from, $to])
            ->sum('amount_pence');

        $spanSeconds = max(1, (int) $from->diffInSeconds($to));
        $prevFrom = $from->copy()->subSeconds($spanSeconds);
        $prevTo = $from->copy()->subSecond();
        $prevRevenue = (int) Order::query()
            ->whereIn('payment_status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value])
            ->whereBetween('placed_at', [$prevFrom, $prevTo])
            ->sum('total_pence');

        $growthPct = $prevRevenue > 0
            ? round((($revenue - $prevRevenue) / $prevRevenue) * 100, 1)
            : null;

        return [
            'orders_count' => $count,
            'revenue_pence' => $revenue,
            'discount_pence' => $discount,
            'shipping_pence' => $shipping,
            'vat_pence' => $vat,
            'refunds_pence' => $refunds,
            'average_order_value_pence' => $count > 0 ? (int) round($revenue / $count) : 0,
            'revenue_growth_pct' => $growthPct,
        ];
    }

    /**
     * Estimated gross profit based solely on products with `cost_price_pence` populated.
     * Clearly distinguished from actual net profit (excludes overheads, fees, and uncosted items).
     *
     * @return array{costed_revenue_pence: int, estimated_cogs_pence: int, estimated_gross_profit_pence: int, costed_items_count: int}
     */
    public function estimatedGrossProfit(Carbon $from, Carbon $to): array
    {
        /** @var object{costed_revenue_pence: int|string|null, estimated_cogs_pence: int|string|null, costed_items_count: int|string|null}|null $agg */
        $agg = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereNull('orders.deleted_at')
            ->whereIn('orders.payment_status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value])
            ->whereBetween('orders.placed_at', [$from, $to])
            ->whereNotNull('products.cost_price_pence')
            ->selectRaw('COALESCE(SUM(GREATEST(0, order_items.total_pence - order_items.tax_pence)), 0) as costed_revenue_pence, COALESCE(SUM(products.cost_price_pence * order_items.quantity), 0) as estimated_cogs_pence, COUNT(*) as costed_items_count')
            ->first();

        $costedRevenue = (int) ($agg->costed_revenue_pence ?? 0);
        $estimatedCogs = (int) ($agg->estimated_cogs_pence ?? 0);

        return [
            'costed_revenue_pence' => $costedRevenue,
            'estimated_cogs_pence' => $estimatedCogs,
            'estimated_gross_profit_pence' => $costedRevenue - $estimatedCogs,
            'costed_items_count' => (int) ($agg->costed_items_count ?? 0),
        ];
    }

    /**
     * @return Collection<int, object{category_name: string, units_sold: int|string, revenue_pence: int|string}>
     */
    public function categoryPerformance(Carbon $from, Carbon $to, int $limit = 8): Collection
    {
        /** @var Collection<int, object{category_name: string, units_sold: int|string, revenue_pence: int|string}> */
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('orders.payment_status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value])
            ->whereBetween('orders.placed_at', [$from, $to])
            ->selectRaw('categories.name as category_name, SUM(order_items.quantity) as units_sold, SUM(order_items.total_pence) as revenue_pence')
            ->groupBy('categories.name')
            ->orderByDesc('revenue_pence')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, object{brand_name: string, units_sold: int|string, revenue_pence: int|string}>
     */
    public function brandPerformance(Carbon $from, Carbon $to, int $limit = 8): Collection
    {
        /** @var Collection<int, object{brand_name: string, units_sold: int|string, revenue_pence: int|string}> */
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('brands', 'brands.id', '=', 'products.brand_id')
            ->whereIn('orders.payment_status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value])
            ->whereBetween('orders.placed_at', [$from, $to])
            ->selectRaw("COALESCE(brands.name, NULLIF(products.brand, ''), 'Unbranded') as brand_name, SUM(order_items.quantity) as units_sold, SUM(order_items.total_pence) as revenue_pence")
            ->groupBy('brand_name')
            ->orderByDesc('revenue_pence')
            ->limit($limit)
            ->get();
    }

    /**
     * @return array{expiring_units: int, expiring_value_pence: int}
     */
    public function expiringStockSummary(int $days = 30): array
    {
        $cutoff = now()->addDays($days)->endOfDay();

        $batches = ProductBatch::query()
            ->where('status', 'active')
            ->where('quantity', '>', 0)
            ->where(function ($q) use ($cutoff): void {
                $q->where(fn ($sq) => $sq->whereNotNull('best_before_date')->where('best_before_date', '<=', $cutoff))
                    ->orWhere(fn ($sq) => $sq->whereNotNull('use_by_date')->where('use_by_date', '<=', $cutoff));
            })
            ->with('product:id,base_price_pence')
            ->get();

        $units = 0;
        $valuePence = 0;
        foreach ($batches as $batch) {
            $units += $batch->quantity;
            $valuePence += $batch->quantity * (int) ($batch->product->base_price_pence ?? 0);
        }

        return [
            'expiring_units' => $units,
            'expiring_value_pence' => $valuePence,
        ];
    }

    /**
     * @return Collection<int, object{tax_rate_bps: int, total_gross_pence: int|string, total_vat_pence: int|string}>
     */
    public function vatBreakdown(Carbon $from, Carbon $to): Collection
    {
        /** @var Collection<int, object{tax_rate_bps: int, total_gross_pence: int|string, total_vat_pence: int|string}> */
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->whereIn('orders.payment_status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value])
            ->whereBetween('orders.placed_at', [$from, $to])
            ->selectRaw('order_items.tax_rate_bps, SUM(order_items.total_pence) as total_gross_pence, SUM(order_items.tax_pence) as total_vat_pence')
            ->groupBy('order_items.tax_rate_bps')
            ->orderByDesc('order_items.tax_rate_bps')
            ->get();
    }

    /**
     * @return Collection<int, object{name: string, sku: ?string, units_sold: int|string, revenue_pence: int|string}>
     */
    public function topProducts(int $limit = 10): Collection
    {
        /** @var Collection<int, object{name: string, sku: ?string, units_sold: int|string, revenue_pence: int|string}> */
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->whereIn('orders.payment_status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value])
            ->selectRaw('order_items.name, order_items.sku, SUM(order_items.quantity) as units_sold, SUM(order_items.total_pence) as revenue_pence')
            ->groupBy('order_items.name', 'order_items.sku')
            ->orderByDesc('revenue_pence')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Coupon>
     */
    public function couponUsage(): Collection
    {
        return Coupon::query()
            ->where('used_count', '>', 0)
            ->orderByDesc('used_count')
            ->get();
    }

    /**
     * @return array{total_units: int, retail_value_pence: int, low_stock_count: int, out_of_stock_count: int}
     */
    public function stockValuation(): array
    {
        $products = Product::query()
            ->where('track_inventory', true)
            ->with('variants')
            ->get();

        $totalUnits = 0;
        $retailValuePence = 0;
        $lowStockCount = 0;
        $outOfStockCount = 0;

        foreach ($products as $product) {
            $units = $product->variants->isNotEmpty()
                ? (int) $product->variants->sum('stock_quantity')
                : $product->stock_quantity;

            $totalUnits += max(0, $units);
            $retailValuePence += max(0, $units) * $product->base_price_pence;

            if ($units <= 0) {
                $outOfStockCount++;
            } elseif ($units <= $product->low_stock_threshold) {
                $lowStockCount++;
            }
        }

        return [
            'total_units' => $totalUnits,
            'retail_value_pence' => $retailValuePence,
            'low_stock_count' => $lowStockCount,
            'out_of_stock_count' => $outOfStockCount,
        ];
    }
}

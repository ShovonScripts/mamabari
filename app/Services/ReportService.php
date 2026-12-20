<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * @return array{orders_count: int, revenue_pence: int, discount_pence: int, shipping_pence: int, vat_pence: int, average_order_value_pence: int}
     */
    public function salesSummary(Carbon $from, Carbon $to): array
    {
        $orders = Order::query()
            ->whereIn('payment_status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value])
            ->whereBetween('placed_at', [$from, $to]);

        $count = (int) $orders->count();
        $revenue = (int) (clone $orders)->sum('total_pence');
        $discount = (int) (clone $orders)->sum('discount_pence');
        $shipping = (int) (clone $orders)->sum('shipping_pence');
        $vat = (int) (clone $orders)->sum('tax_pence');

        return [
            'orders_count' => $count,
            'revenue_pence' => $revenue,
            'discount_pence' => $discount,
            'shipping_pence' => $shipping,
            'vat_pence' => $vat,
            'average_order_value_pence' => $count > 0 ? (int) round($revenue / $count) : 0,
        ];
    }

    /**
     * @return Collection<int, object{tax_rate_bps: int, total_gross_pence: int|string, total_vat_pence: int|string}>
     */
    public function vatBreakdown(Carbon $from, Carbon $to): Collection
    {
        /** @var Collection<int, object{tax_rate_bps: int, total_gross_pence: int|string, total_vat_pence: int|string}> */
        return OrderItem::query()
            ->whereHas('order', fn ($q) => $q
                ->whereIn('payment_status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value])
                ->whereBetween('placed_at', [$from, $to]))
            ->selectRaw('tax_rate_bps, SUM(total_pence) as total_gross_pence, SUM(tax_pence) as total_vat_pence')
            ->groupBy('tax_rate_bps')
            ->orderByDesc('tax_rate_bps')
            ->get();
    }

    /**
     * @return Collection<int, object{name: string, sku: ?string, units_sold: int|string, revenue_pence: int|string}>
     */
    public function topProducts(int $limit = 10): Collection
    {
        /** @var Collection<int, object{name: string, sku: ?string, units_sold: int|string, revenue_pence: int|string}> */
        return OrderItem::query()
            ->whereHas('order', fn ($q) => $q->whereIn('payment_status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value]))
            ->selectRaw('name, sku, SUM(quantity) as units_sold, SUM(total_pence) as revenue_pence')
            ->groupBy('name', 'sku')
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

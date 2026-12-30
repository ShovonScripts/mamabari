<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Product;
use App\Services\ReportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $navigationLabel = 'Reports & VAT';

    protected static ?string $title = 'Reports & Analytics';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.reports';

    public string $period = '30d';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasRole('super_admin') || $user->can('view_reports'));
    }

    public function setPeriod(string $period): void
    {
        if (in_array($period, ['7d', '30d', '90d', 'year'], true)) {
            $this->period = $period;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        [$from, $to] = $this->dateRange();
        $reports = app(ReportService::class);
        $sales = $reports->salesSummary($from, $to);
        $vat = $reports->vatBreakdown($from, $to);
        $topProducts = $reports->topProducts(10);

        $maxProductRevenue = 0;
        foreach ($topProducts as $item) {
            $rev = (int) $item->revenue_pence;
            if ($rev > $maxProductRevenue) {
                $maxProductRevenue = $rev;
            }
        }

        $totalVatGross = 0;
        $totalVatIncluded = 0;
        foreach ($vat as $row) {
            $totalVatGross += (int) $row->total_gross_pence;
            $totalVatIncluded += (int) $row->total_vat_pence;
        }

        return [
            'sales' => $sales,
            'netSalesPence' => max(0, $sales['revenue_pence'] - $sales['vat_pence'] - $sales['shipping_pence']),
            'vat' => $vat,
            'totalVatGross' => $totalVatGross,
            'totalVatIncluded' => $totalVatIncluded,
            'topProducts' => $topProducts,
            'maxProductRevenue' => $maxProductRevenue,
            'coupons' => $reports->couponUsage(),
            'stock' => $reports->stockValuation(),
            'expiringStock' => $reports->expiringStockSummary(30),
            'grossProfit' => $reports->estimatedGrossProfit($from, $to),
            'categoryPerformance' => $reports->categoryPerformance($from, $to),
            'brandPerformance' => $reports->brandPerformance($from, $to),
            'fromLabel' => $from->format('d/m/Y'),
            'toLabel' => $to->format('d/m/Y'),
            'periodLabel' => match ($this->period) {
                '7d' => 'Last 7 days',
                '90d' => 'Last 90 days',
                'year' => 'This year',
                default => 'Last 30 days',
            },
        ];
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportSummaryCsv')
                ->label('Sales CSV')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('gray')
                ->action(function (): StreamedResponse {
                    [$from, $to] = $this->dateRange();
                    $sales = app(ReportService::class)->salesSummary($from, $to);

                    return response()->streamDownload(function () use ($sales, $from, $to): void {
                        $out = fopen('php://output', 'w');
                        if ($out === false) {
                            return;
                        }
                        fputcsv($out, ['Metric', 'Value']);
                        fputcsv($out, ['Period From', $from->format('d/m/Y')]);
                        fputcsv($out, ['Period To', $to->format('d/m/Y')]);
                        fputcsv($out, ['Paid Orders', (string) $sales['orders_count']]);
                        fputcsv($out, ['Gross Revenue (GBP)', number_format($sales['revenue_pence'] / 100, 2, '.', '')]);
                        fputcsv($out, ['Discounts Given (GBP)', number_format($sales['discount_pence'] / 100, 2, '.', '')]);
                        fputcsv($out, ['Shipping Collected (GBP)', number_format($sales['shipping_pence'] / 100, 2, '.', '')]);
                        fputcsv($out, ['VAT Included (GBP)', number_format($sales['vat_pence'] / 100, 2, '.', '')]);
                        fputcsv($out, ['Average Order Value (GBP)', number_format($sales['average_order_value_pence'] / 100, 2, '.', '')]);
                        fclose($out);
                    }, 'mamabari-sales-summary.csv', ['Content-Type' => 'text/csv']);
                }),
            Action::make('exportVatCsv')
                ->label('Export VAT CSV')
                ->icon(Heroicon::OutlinedReceiptPercent)
                ->color('primary')
                ->action(function (): StreamedResponse {
                    [$from, $to] = $this->dateRange();
                    $rows = app(ReportService::class)->vatBreakdown($from, $to);

                    return response()->streamDownload(function () use ($rows): void {
                        $out = fopen('php://output', 'w');
                        if ($out === false) {
                            return;
                        }
                        fputcsv($out, ['VAT Rate (%)', 'Gross Total (GBP)', 'Net Ex-VAT (GBP)', 'VAT Extracted (GBP)']);
                        foreach ($rows as $row) {
                            $gross = (int) $row->total_gross_pence;
                            $vat = (int) $row->total_vat_pence;
                            fputcsv($out, [
                                number_format(((int) $row->tax_rate_bps) / 100, 2),
                                number_format($gross / 100, 2, '.', ''),
                                number_format(($gross - $vat) / 100, 2, '.', ''),
                                number_format($vat / 100, 2, '.', ''),
                            ]);
                        }
                        fclose($out);
                    }, 'mamabari-vat-report.csv', ['Content-Type' => 'text/csv']);
                }),
            Action::make('exportStockCsv')
                ->label('Export Stock CSV')
                ->icon(Heroicon::OutlinedCube)
                ->color('gray')
                ->action(function (): StreamedResponse {
                    $products = Product::query()
                        ->with('variants')
                        ->orderBy('name')
                        ->get();

                    return response()->streamDownload(function () use ($products): void {
                        $out = fopen('php://output', 'w');
                        if ($out === false) {
                            return;
                        }
                        fputcsv($out, ['Product ID', 'Product', 'Variant SKU', 'Type', 'Stock Quantity', 'Price (GBP)']);
                        foreach ($products as $p) {
                            if ($p->variants->isNotEmpty()) {
                                foreach ($p->variants as $variant) {
                                    fputcsv($out, [
                                        $p->id,
                                        $p->name,
                                        $variant->sku,
                                        'variant',
                                        $variant->stock_quantity,
                                        number_format($variant->effectivePricePence($p->base_price_pence) / 100, 2, '.', ''),
                                    ]);
                                }
                            } else {
                                fputcsv($out, [
                                    $p->id,
                                    $p->name,
                                    $p->sku ?? '',
                                    'simple',
                                    $p->stock_quantity,
                                    number_format($p->base_price_pence / 100, 2, '.', ''),
                                ]);
                            }
                        }
                        fclose($out);
                    }, 'mamabari-stock-report.csv', ['Content-Type' => 'text/csv']);
                }),
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function dateRange(): array
    {
        return match ($this->period) {
            '7d' => [now()->subDays(7), now()],
            '90d' => [now()->subDays(90), now()],
            'year' => [now()->startOfYear(), now()],
            default => [now()->subDays(30), now()],
        };
    }
}

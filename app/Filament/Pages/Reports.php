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

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.reports';

    public string $period = '30d';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        [$from, $to] = $this->dateRange();
        $reports = app(ReportService::class);

        return [
            'sales' => $reports->salesSummary($from, $to),
            'vat' => $reports->vatBreakdown($from, $to),
            'topProducts' => $reports->topProducts(10),
            'coupons' => $reports->couponUsage(),
            'stock' => $reports->stockValuation(),
            'fromLabel' => $from->format('d/m/Y'),
            'toLabel' => $to->format('d/m/Y'),
        ];
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportVatCsv')
                ->label('Export VAT CSV')
                ->action(function (): StreamedResponse {
                    [$from, $to] = $this->dateRange();
                    $rows = app(ReportService::class)->vatBreakdown($from, $to);

                    return response()->streamDownload(function () use ($rows): void {
                        $out = fopen('php://output', 'w');
                        if ($out === false) {
                            return;
                        }
                        fputcsv($out, ['VAT Rate (%)', 'Gross Total (GBP)', 'VAT Extracted (GBP)']);
                        foreach ($rows as $row) {
                            fputcsv($out, [
                                number_format(((int) $row->tax_rate_bps) / 100, 2),
                                number_format(((int) $row->total_gross_pence) / 100, 2, '.', ''),
                                number_format(((int) $row->total_vat_pence) / 100, 2, '.', ''),
                            ]);
                        }
                        fclose($out);
                    }, 'mamabari-vat-report.csv', ['Content-Type' => 'text/csv']);
                }),
            Action::make('exportStockCsv')
                ->label('Export Stock CSV')
                ->action(function (): StreamedResponse {
                    $products = Product::query()->orderBy('name')->get(['id', 'name', 'sku', 'stock_quantity', 'base_price_pence']);

                    return response()->streamDownload(function () use ($products): void {
                        $out = fopen('php://output', 'w');
                        if ($out === false) {
                            return;
                        }
                        fputcsv($out, ['ID', 'Product', 'SKU', 'Stock Quantity', 'Price (GBP)']);
                        foreach ($products as $p) {
                            fputcsv($out, [
                                $p->id,
                                $p->name,
                                $p->sku ?? '',
                                $p->stock_quantity,
                                number_format($p->base_price_pence / 100, 2, '.', ''),
                            ]);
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

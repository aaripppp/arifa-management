<?php

namespace App\Services;

use App\MarketplacePlatform;
use App\Models\Advertisement;
use App\Models\Sale;
use App\SaleStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardAnalyticsService
{
    /**
     * Build all dashboard data for an inclusive order-date period.
     *
     * @return array{
     *     sales_summary: array<string, int|string>,
     *     cash_received: string,
     *     advertising_cost: string,
     *     estimated_profit_after_advertising: string,
     *     chart: array{granularity: string, points: array<int, array<string, int|string>>, has_data: bool},
     *     status_summary: array<string, int>,
     *     recent_sales: Collection<int, Sale>,
     *     active_advertisement: ?Advertisement,
     *     active_advertisement_performance: ?array<string, mixed>
     * }
     */
    public function build(string $startDate, string $endDate, ?MarketplacePlatform $platform = null): array
    {
        $summary = $this->salesSummary($startDate, $endDate, $platform);
        $cashReceived = $this->cashReceived($startDate, $endDate, $platform);
        $advertisingCost = $this->advertisingCost($startDate, $endDate, $platform);
        $activeAdvertisements = Advertisement::query()
            ->running()
            ->when($platform !== null, fn ($query) => $query->where('platform', $platform->value))
            ->get();
        $activePerformances = app(AdvertisingPerformanceCalculator::class)
            ->forAdvertisements($activeAdvertisements, SaleStatus::Paid->value);
        $activeAdvertisement = $activeAdvertisements->first();
        $activePerformance = $activeAdvertisement
            ? $activePerformances->get($activeAdvertisement->id)
            : null;

        return [
            'sales_summary' => $summary['sales_summary'],
            'cash_received' => $cashReceived,
            'advertising_cost' => $advertisingCost,
            'estimated_profit_after_advertising' => $this->subtract(
                (string) $summary['sales_summary']['estimated_profit'],
                $advertisingCost,
            ),
            'chart' => $this->salesChart($startDate, $endDate, $platform),
            'status_summary' => $summary['status_summary'],
            'recent_sales' => Sale::query()
                ->when($platform !== null, fn ($query) => $query->where('platform', $platform->value))
                ->whereDate('order_date', '>=', $startDate)
                ->whereDate('order_date', '<=', $endDate)
                ->orderByDesc('order_date')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
            'active_advertisement' => $activeAdvertisement,
            'active_advertisement_performance' => $activePerformance,
            'active_advertisements' => $activeAdvertisements,
            'active_advertisement_performances' => $activePerformances,
        ];
    }

    /**
     * @return array{
     *     sales_summary: array<string, int|string>,
     *     status_summary: array<string, int>
     * }
     */
    private function salesSummary(string $startDate, string $endDate, ?MarketplacePlatform $platform): array
    {
        $row = Sale::query()
            ->when($platform !== null, fn ($query) => $query->where('platform', $platform->value))
            ->whereDate('order_date', '>=', $startDate)
            ->whereDate('order_date', '<=', $endDate)
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN status != 'cancelled' THEN sale_amount ELSE 0 END), 0) AS net_sales,
                 COALESCE(COUNT(id), 0) AS incoming_orders,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN quantity ELSE 0 END), 0) AS total_quantity,
                COALESCE(SUM(CASE WHEN status IN ('pending', 'packing', 'shipped', 'received') THEN 1 ELSE 0 END), 0) AS unpaid_orders,
                COALESCE(SUM(CASE WHEN status != 'cancelled' THEN estimated_profit ELSE 0 END), 0) AS estimated_profit,
                 COALESCE(SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled_orders,
                 COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_orders,
                 COALESCE(SUM(CASE WHEN status = 'packing' THEN 1 ELSE 0 END), 0) AS packing_orders,
                COALESCE(SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END), 0) AS shipped_orders,
                COALESCE(SUM(CASE WHEN status = 'received' THEN 1 ELSE 0 END), 0) AS received_orders,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END), 0) AS paid_orders"
            )
            ->first();

        return [
            'sales_summary' => [
                'net_sales' => $this->normalizeDecimal((string) ($row->net_sales ?? '0')),
                'incoming_orders' => (int) ($row->incoming_orders ?? 0),
                'total_quantity' => (int) ($row->total_quantity ?? 0),
                'unpaid_orders' => (int) ($row->unpaid_orders ?? 0),
                'estimated_profit' => $this->normalizeDecimal((string) ($row->estimated_profit ?? '0')),
                'cancelled_orders' => (int) ($row->cancelled_orders ?? 0),
            ],
            'status_summary' => [
                SaleStatus::Pending->value => (int) ($row->pending_orders ?? 0),
                SaleStatus::Packing->value => (int) ($row->packing_orders ?? 0),
                SaleStatus::Shipped->value => (int) ($row->shipped_orders ?? 0),
                SaleStatus::Received->value => (int) ($row->received_orders ?? 0),
                SaleStatus::Paid->value => (int) ($row->paid_orders ?? 0),
                SaleStatus::Cancelled->value => (int) ($row->cancelled_orders ?? 0),
            ],
        ];
    }

    private function cashReceived(string $startDate, string $endDate, ?MarketplacePlatform $platform): string
    {
        $amount = Sale::query()
            ->when($platform !== null, fn ($query) => $query->where('platform', $platform->value))
            ->where('status', SaleStatus::Paid)
            ->whereDate('funds_received_date', '>=', $startDate)
            ->whereDate('funds_received_date', '<=', $endDate)
            ->sum('sale_amount');

        return $this->normalizeDecimal((string) $amount);
    }

    private function advertisingCost(string $startDate, string $endDate, ?MarketplacePlatform $platform): string
    {
        return $this->normalizeDecimal((string) Advertisement::query()
            ->when($platform !== null, fn ($query) => $query->where('platform', $platform->value))
            ->whereDate('start_date', '>=', $startDate)
            ->whereDate('start_date', '<=', $endDate)
            ->sum('cost'));
    }

    /**
     * @return array{granularity: string, points: array<int, array<string, int|string>>, has_data: bool}
     */
    private function salesChart(string $startDate, string $endDate, ?MarketplacePlatform $platform): array
    {
        $start = CarbonImmutable::parse($startDate, 'Asia/Jakarta');
        $end = CarbonImmutable::parse($endDate, 'Asia/Jakarta');
        $days = $start->diffInDays($end) + 1;
        $granularity = $days <= 31 ? 'day' : ($days <= 180 ? 'week' : 'month');
        $driver = DB::connection()->getDriverName();
        $periodExpression = $this->periodExpression($granularity, $driver);

        $rows = Sale::query()
            ->excludeCancelled()
            ->when($platform !== null, fn ($query) => $query->where('platform', $platform->value))
            ->whereDate('order_date', '>=', $startDate)
            ->whereDate('order_date', '<=', $endDate)
            ->selectRaw("$periodExpression AS period")
            ->selectRaw('COUNT(id) AS total_orders')
            ->selectRaw('COALESCE(SUM(sale_amount), 0) AS sales_amount')
            ->selectRaw('COALESCE(SUM(estimated_profit), 0) AS estimated_profit')
            ->groupByRaw($periodExpression)
            ->orderBy('period')
            ->get()
            ->keyBy('period');

        $points = [];
        $cursor = $this->chartCursor($start, $granularity);
        $lastCursor = $this->chartCursor($end, $granularity);

        while ($cursor <= $lastCursor) {
            $key = $this->periodKey($cursor, $granularity, $driver);
            $row = $rows->get($key);
            $points[] = [
                'label' => $this->periodLabel($cursor, $granularity),
                'sales_amount' => $this->normalizeDecimal((string) ($row->sales_amount ?? '0')),
                'estimated_profit' => $this->normalizeDecimal((string) ($row->estimated_profit ?? '0')),
                'total_orders' => (int) ($row->total_orders ?? 0),
            ];
            $cursor = $this->nextCursor($cursor, $granularity);
        }

        return [
            'granularity' => $granularity,
            'points' => $points,
            'has_data' => collect($points)->contains(fn (array $point): bool => $point['total_orders'] > 0),
        ];
    }

    private function periodExpression(string $granularity, string $driver): string
    {
        if ($driver === 'sqlite') {
            return match ($granularity) {
                'month' => "strftime('%Y-%m', order_date)",
                'week' => "strftime('%Y-%W', order_date)",
                default => "strftime('%Y-%m-%d', order_date)",
            };
        }

        return match ($granularity) {
            'week' => "DATE_FORMAT(order_date, '%x-%v')",
            'month' => "DATE_FORMAT(order_date, '%Y-%m')",
            default => "DATE_FORMAT(order_date, '%Y-%m-%d')",
        };
    }

    private function chartCursor(CarbonImmutable $date, string $granularity): CarbonImmutable
    {
        return match ($granularity) {
            'week' => $date->startOfWeek(),
            'month' => $date->startOfMonth(),
            default => $date->startOfDay(),
        };
    }

    private function nextCursor(CarbonImmutable $date, string $granularity): CarbonImmutable
    {
        return match ($granularity) {
            'week' => $date->addWeek(),
            'month' => $date->addMonth(),
            default => $date->addDay(),
        };
    }

    private function periodKey(CarbonImmutable $date, string $granularity, string $driver): string
    {
        return match ($granularity) {
            'week' => $driver === 'sqlite'
                ? $date->format('Y-W')
                : $date->isoWeekYear.'-'.str_pad((string) $date->isoWeek, 2, '0', STR_PAD_LEFT),
            'month' => $date->format('Y-m'),
            default => $date->format('Y-m-d'),
        };
    }

    private function periodLabel(CarbonImmutable $date, string $granularity): string
    {
        return match ($granularity) {
            'week' => 'Minggu '.$date->format('d/m'),
            'month' => $date->format('M Y'),
            default => $date->format('d/m'),
        };
    }

    private function normalizeDecimal(string $value): string
    {
        $value = trim($value);
        $negative = str_starts_with($value, '-');
        $value = ltrim($value, '+-');
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');
        $whole = ltrim($whole, '0') ?: '0';
        $fraction = str_pad(substr($fraction, 0, 2), 2, '0');

        return ($negative && ($whole !== '0' || $fraction !== '00') ? '-' : '').$whole.'.'.$fraction;
    }

    private function decimalToCents(string $value): int
    {
        $normalized = $this->normalizeDecimal($value);
        $negative = str_starts_with($normalized, '-');
        [$whole, $fraction] = explode('.', ltrim($normalized, '-'));
        $cents = ((int) $whole * 100) + (int) $fraction;

        return $negative ? -$cents : $cents;
    }

    private function subtract(string $left, string $right): string
    {
        $cents = $this->decimalToCents($left) - $this->decimalToCents($right);
        $negative = $cents < 0;
        $cents = abs($cents);

        return ($negative ? '-' : '').intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}

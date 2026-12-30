<?php

namespace App\Services;

use App\Models\Advertisement;
use App\Models\Sale;
use App\SaleStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdvertisingPerformanceCalculator
{
    /**
     * Calculate summary values for all advertisements matching the active filters.
     *
     * @return array{
     *     total_advertising_cost: string,
     *     total_orders: int,
     *     total_sales_amount: string,
     *     estimated_profit: string,
     *     estimated_profit_after_advertising: string,
     *     profit_sign: int,
     *     profit_after_advertising_sign: int
     * }
     */
    public function summaryForAdvertisements(Builder $advertisements, ?string $salesStatus = null): array
    {
        $advertisingCost = $this->normalizeDecimal((string) (
            (clone $advertisements)
                ->reorder()
                ->selectRaw('COALESCE(SUM(advertisements.cost), 0) AS total_advertising_cost')
                ->value('total_advertising_cost') ?? '0'
        ));
        $today = CarbonImmutable::now('Asia/Jakarta')->toDateString();
        $filteredAdvertisementIds = (clone $advertisements)->reorder()->select('advertisements.id');
        $sales = Sale::query()
            ->join('advertisements', function (JoinClause $join) use ($today): void {
                $join->whereColumn('sales.platform', 'advertisements.platform')
                    ->whereColumn('sales.order_date', '>=', 'advertisements.start_date')
                    ->whereRaw('sales.order_date <= COALESCE(advertisements.end_date, ?)', [$today]);
            })
            ->whereIn('advertisements.id', $filteredAdvertisementIds)
            ->where('sales.status', '!=', SaleStatus::Cancelled->value)
            ->when($salesStatus !== null && $salesStatus !== '', function (Builder $query) use ($salesStatus): void {
                $query->where('sales.status', $salesStatus);
            })
            ->selectRaw(
                'COUNT(sales.id) AS total_orders,
                COALESCE(SUM(sales.sale_amount), 0) AS total_sales_amount,
                COALESCE(SUM(sales.estimated_profit), 0) AS estimated_profit'
            )
            ->first();
        $estimatedProfit = $this->normalizeDecimal((string) ($sales->estimated_profit ?? '0'));
        $estimatedProfitAfterAdvertising = $this->subtract($estimatedProfit, $advertisingCost);

        return [
            'total_advertising_cost' => $advertisingCost,
            'total_orders' => (int) ($sales->total_orders ?? 0),
            'total_sales_amount' => $this->normalizeDecimal((string) ($sales->total_sales_amount ?? '0')),
            'estimated_profit' => $estimatedProfit,
            'estimated_profit_after_advertising' => $estimatedProfitAfterAdvertising,
            'profit_sign' => $this->sign($estimatedProfit),
            'profit_after_advertising_sign' => $this->sign($estimatedProfitAfterAdvertising),
        ];
    }

    /**
     * Calculate current sales performance for a page of advertisements.
     *
     * @param  Collection<int, Advertisement>  $advertisements
     * @return Collection<int, array{
     *     total_orders: int,
     *     total_quantity: int,
     *     total_sales_amount: string,
     *     estimated_profit: string,
     *     estimated_profit_after_advertising: string,
     *     cost_per_order: ?string,
     *     sales_cost_ratio: string,
     *     profit_sign: int,
     *     profit_after_advertising_sign: int
     * }>
     */
    public function forAdvertisements(Collection $advertisements, ?string $salesStatus = null): Collection
    {
        if ($advertisements->isEmpty()) {
            return collect();
        }

        $today = CarbonImmutable::now('Asia/Jakarta')->toDateString();
        $rows = Advertisement::query()
            ->whereKey($advertisements->pluck('id')->all())
            ->leftJoin('sales', function (JoinClause $join) use ($salesStatus, $today): void {
                $join->whereColumn('sales.platform', 'advertisements.platform')
                    ->whereColumn('sales.order_date', '>=', 'advertisements.start_date')
                    ->whereRaw('sales.order_date <= COALESCE(advertisements.end_date, ?)', [$today])
                    ->where('sales.status', '!=', SaleStatus::Cancelled->value);

                if ($salesStatus !== null && $salesStatus !== '') {
                    $join->where('sales.status', $salesStatus);
                }
            })
            ->select([
                'advertisements.id',
                DB::raw('COUNT(sales.id) AS total_orders'),
                DB::raw('COALESCE(SUM(sales.quantity), 0) AS total_quantity'),
                DB::raw('COALESCE(SUM(sales.sale_amount), 0) AS total_sales_amount'),
                DB::raw('COALESCE(SUM(sales.estimated_profit), 0) AS estimated_profit'),
            ])
            ->groupBy('advertisements.id')
            ->get()
            ->keyBy('id');

        return $advertisements->mapWithKeys(function (Advertisement $advertisement) use ($rows): array {
            $row = $rows->get($advertisement->id);
            $totalOrders = (int) ($row->total_orders ?? 0);
            $totalQuantity = (int) ($row->total_quantity ?? 0);
            $totalSalesAmount = $this->normalizeDecimal((string) ($row->total_sales_amount ?? '0'));
            $estimatedProfit = $this->normalizeDecimal((string) ($row->estimated_profit ?? '0'));
            $advertisingCost = $this->normalizeDecimal((string) $advertisement->cost);
            $estimatedProfitAfterAdvertising = $this->subtract($estimatedProfit, $advertisingCost);

            return [
                $advertisement->id => [
                    'total_orders' => $totalOrders,
                    'total_quantity' => $totalQuantity,
                    'total_sales_amount' => $totalSalesAmount,
                    'estimated_profit' => $estimatedProfit,
                    'estimated_profit_after_advertising' => $estimatedProfitAfterAdvertising,
                    'cost_per_order' => $totalOrders > 0
                        ? $this->divide($advertisingCost, (string) $totalOrders, 2, false)
                        : null,
                    'sales_cost_ratio' => $this->divide($totalSalesAmount, $advertisingCost, 2),
                    'profit_sign' => $this->sign($estimatedProfit),
                    'profit_after_advertising_sign' => $this->sign($estimatedProfitAfterAdvertising),
                ],
            ];
        });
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
        $unsigned = ltrim($normalized, '-');
        [$whole, $fraction] = explode('.', $unsigned);
        $cents = ((int) $whole * 100) + (int) $fraction;

        return $negative ? -$cents : $cents;
    }

    private function centsToDecimal(int $cents): string
    {
        $negative = $cents < 0;
        $cents = abs($cents);

        return ($negative ? '-' : '').intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function subtract(string $left, string $right): string
    {
        return $this->centsToDecimal($this->decimalToCents($left) - $this->decimalToCents($right));
    }

    private function divide(string $dividend, string $divisor, int $precision = 2, bool $trimTrailingZeros = true): string
    {
        $dividendCents = $this->decimalToCents($dividend);
        $divisorCents = $this->decimalToCents($divisor);

        if ($divisorCents === 0) {
            return '0';
        }

        $negative = ($dividendCents < 0) xor ($divisorCents < 0);
        $dividendCents = abs($dividendCents);
        $divisorCents = abs($divisorCents);
        $scale = 10 ** $precision;
        $scaled = $dividendCents * $scale;
        $quotient = intdiv($scaled, $divisorCents);
        $remainder = $scaled % $divisorCents;

        if ($remainder * 2 >= $divisorCents) {
            $quotient++;
        }

        if ($precision === 0) {
            return ($negative ? '-' : '').(string) $quotient;
        }

        $whole = intdiv($quotient, $scale);
        $fraction = str_pad((string) ($quotient % $scale), $precision, '0', STR_PAD_LEFT);
        if ($trimTrailingZeros) {
            $fraction = rtrim($fraction, '0');

            if ($fraction === '') {
                return ($negative ? '-' : '').$whole;
            }
        }

        return ($negative ? '-' : '').$whole.'.'.$fraction;
    }

    private function sign(string $value): int
    {
        return $this->decimalToCents($value) <=> 0;
    }
}

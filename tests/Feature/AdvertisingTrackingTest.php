<?php

namespace Tests\Feature;

use App\Livewire\Advertising\AdvertisingManagement;
use App\Models\Advertisement;
use App\Models\Sale;
use App\Models\User;
use App\SaleStatus;
use App\Services\AdvertisingPerformanceCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AdvertisingTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tracking_uses_inclusive_cross_year_period_and_order_date(): void
    {
        $startDate = today()->subYear()->setMonth(12)->setDay(29)->toDateString();
        $endDate = today()->subYear()->addYear()->setMonth(1)->setDay(1)->toDateString();
        $advertisement = Advertisement::factory()->create([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'cost' => '50000.00',
        ]);

        Sale::factory()->paid()->create([
            'order_date' => $startDate,
            'funds_received_date' => today()->toDateString(),
            'quantity' => 2,
            'sale_amount' => '100000.00',
            'estimated_profit' => '25000.00',
        ]);
        Sale::factory()->paid()->create([
            'order_date' => $endDate,
            'funds_received_date' => today()->toDateString(),
            'quantity' => 3,
            'sale_amount' => '150000.00',
            'estimated_profit' => '50000.00',
        ]);
        Sale::factory()->paid()->create([
            'order_date' => today()->subYear()->setMonth(1)->setDay(2)->toDateString(),
            'funds_received_date' => today()->toDateString(),
        ]);

        $performance = app(AdvertisingPerformanceCalculator::class)
            ->forAdvertisements(Advertisement::whereKey($advertisement->id)->get(), SaleStatus::Paid->value)
            ->get($advertisement->id);

        $this->assertSame(2, $performance['total_orders']);
        $this->assertSame(5, $performance['total_quantity']);
        $this->assertSame('250000.00', $performance['total_sales_amount']);
        $this->assertSame('75000.00', $performance['estimated_profit']);
    }

    public function test_status_filter_defaults_to_paid_and_all_status_excludes_cancelled(): void
    {
        $this->actingAs(User::factory()->create());
        $advertisement = Advertisement::factory()->create([
            'start_date' => today()->subDays(3)->toDateString(),
            'cost' => '50000.00',
        ]);

        Sale::factory()->paid()->create([
            'order_date' => today()->subDay()->toDateString(),
            'quantity' => 2,
            'sale_amount' => '100000.00',
        ]);
        Sale::factory()->create([
            'order_date' => today()->subDay()->toDateString(),
            'status' => SaleStatus::Pending->value,
            'quantity' => 3,
            'sale_amount' => '150000.00',
        ]);
        Sale::factory()->cancelled()->create([
            'order_date' => today()->subDay()->toDateString(),
            'quantity' => 10,
            'sale_amount' => '900000.00',
        ]);

        $component = Livewire::test(AdvertisingManagement::class)
            ->assertSet('salesStatusFilter', SaleStatus::Paid->value)
            ->assertSee('sales-status-filter')
            ->set('salesStatusFilter', '')
            ->assertSet('salesStatusFilter', '');

        $component->call('$refresh')->assertSee('Iklan Shopee');

        $allStatuses = app(AdvertisingPerformanceCalculator::class)
            ->forAdvertisements(Advertisement::whereKey($advertisement->id)->get(), null)
            ->get($advertisement->id);

        $this->assertSame(2, $allStatuses['total_orders']);
        $this->assertSame(5, $allStatuses['total_quantity']);

        $pendingOnly = app(AdvertisingPerformanceCalculator::class)
            ->forAdvertisements(Advertisement::whereKey($advertisement->id)->get(), SaleStatus::Pending->value)
            ->get($advertisement->id);

        $this->assertSame(1, $pendingOnly['total_orders']);
    }

    public function test_calculations_use_decimal_values_and_handle_empty_tracking(): void
    {
        $advertisement = Advertisement::factory()->create([
            'start_date' => today()->subDays(2)->toDateString(),
            'cost' => '50000.00',
        ]);
        Sale::factory()->paid()->count(10)->create([
            'order_date' => today()->subDay()->toDateString(),
            'quantity' => 1,
            'sale_amount' => '75000.00',
            'estimated_profit' => '25000.00',
        ]);

        $performance = app(AdvertisingPerformanceCalculator::class)
            ->forAdvertisements(Advertisement::whereKey($advertisement->id)->get(), SaleStatus::Paid->value)
            ->get($advertisement->id);

        $this->assertSame(10, $performance['total_orders']);
        $this->assertSame(10, $performance['total_quantity']);
        $this->assertSame('750000.00', $performance['total_sales_amount']);
        $this->assertSame('250000.00', $performance['estimated_profit']);
        $this->assertSame('200000.00', $performance['estimated_profit_after_advertising']);
        $this->assertSame('5000.00', $performance['cost_per_order']);
        $this->assertSame('15', $performance['sales_cost_ratio']);

        $emptyAdvertisement = Advertisement::factory()->create([
            'start_date' => today()->toDateString(),
            'cost' => '50000.00',
        ]);
        $emptyPerformance = app(AdvertisingPerformanceCalculator::class)
            ->forAdvertisements(Advertisement::whereKey($emptyAdvertisement->id)->get(), SaleStatus::Paid->value)
            ->get($emptyAdvertisement->id);

        $this->assertSame(0, $emptyPerformance['total_orders']);
        $this->assertSame('0.00', $emptyPerformance['total_sales_amount']);
        $this->assertSame('-50000.00', $emptyPerformance['estimated_profit_after_advertising']);
        $this->assertNull($emptyPerformance['cost_per_order']);
        $this->assertSame('0', $emptyPerformance['sales_cost_ratio']);
        $this->assertSame(-1, $emptyPerformance['profit_after_advertising_sign']);
    }

    public function test_tracking_query_is_batch_and_results_are_dynamic(): void
    {
        $advertisements = Advertisement::factory()->count(3)->create([
            'start_date' => today()->subDays(2)->toDateString(),
            'cost' => '100000.00',
        ]);
        Sale::factory()->paid()->create([
            'order_date' => today()->subDay()->toDateString(),
            'sale_amount' => '100000.00',
            'estimated_profit' => '10000.00',
        ]);

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $calculator = app(AdvertisingPerformanceCalculator::class);
        $first = $calculator->forAdvertisements($advertisements, SaleStatus::Paid->value);

        $this->assertSame(1, $queries);
        $this->assertCount(3, $first);

        $sale = Sale::query()->firstOrFail();
        $sale->update([
            'sale_amount' => '200000.00',
            'estimated_profit' => '-5000.00',
        ]);
        $advertisements->first()->update(['cost' => '25000.00']);

        $updated = $calculator->forAdvertisements($advertisements, SaleStatus::Paid->value);

        $this->assertSame('200000.00', $updated->first()['total_sales_amount']);
        $this->assertSame('-5000.00', $updated->first()['estimated_profit']);
        $this->assertSame('-30000.00', $updated->first()['estimated_profit_after_advertising']);
    }
}

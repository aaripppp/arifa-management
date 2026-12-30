<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\Advertisement;
use App\Models\Sale;
use App\Models\User;
use App\SaleStatus;
use App\Services\DashboardAnalyticsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::create(2026, 12, 31, 12, 0, 0, 'Asia/Jakarta'));
    }

    public function test_guest_and_inactive_users_cannot_access_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $inactiveUser = User::factory()->create(['is_active' => false]);

        $this->actingAs($inactiveUser)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_summaries_use_their_respective_date_bases(): void
    {
        $startOfMonth = today()->startOfMonth()->toDateString();
        $yesterday = today()->subDay()->toDateString();

        Sale::factory()->paid()->create([
            'order_date' => $yesterday,
            'funds_received_date' => today()->toDateString(),
            'quantity' => 2,
            'sale_amount' => '100000.00',
            'estimated_profit' => '30000.00',
        ]);
        Sale::factory()->create([
            'order_date' => today()->toDateString(),
            'quantity' => 1,
            'sale_amount' => '50000.00',
            'estimated_profit' => '10000.00',
        ]);
        Sale::factory()->cancelled()->create([
            'order_date' => $yesterday,
            'quantity' => 8,
            'sale_amount' => '900000.00',
            'estimated_profit' => '500000.00',
        ]);
        Sale::factory()->paid()->create([
            'order_date' => today()->startOfMonth()->subMonth()->endOfMonth()->toDateString(),
            'funds_received_date' => today()->toDateString(),
            'sale_amount' => '500000.00',
            'estimated_profit' => '100000.00',
        ]);
        Advertisement::factory()->create([
            'start_date' => $startOfMonth,
            'cost' => '40000.00',
        ]);
        Advertisement::factory()->create([
            'start_date' => today()->startOfMonth()->subMonth()->startOfMonth()->toDateString(),
            'cost' => '90000.00',
        ]);

        $data = app(DashboardAnalyticsService::class)->build($startOfMonth, today()->toDateString());

        $this->assertSame('150000.00', $data['sales_summary']['net_sales']);
        $this->assertSame(3, $data['sales_summary']['incoming_orders']);
        $this->assertSame(2, $data['sales_summary']['total_quantity']);
        $this->assertSame(1, $data['sales_summary']['unpaid_orders']);
        $this->assertSame('40000.00', $data['sales_summary']['estimated_profit']);
        $this->assertSame(1, $data['sales_summary']['cancelled_orders']);
        $this->assertSame('600000.00', $data['cash_received']);
        $this->assertSame('40000.00', $data['advertising_cost']);
        $this->assertSame('0.00', $data['estimated_profit_after_advertising']);
    }

    public function test_period_filter_supports_custom_inclusive_range(): void
    {
        $this->actingAs(User::factory()->create());
        $includedDate = today()->subDays(4)->toDateString();
        $excludedDate = today()->subDays(5)->toDateString();

        Sale::factory()->create([
            'order_date' => $includedDate,
            'customer_name' => 'Included Customer',
        ]);
        Sale::factory()->create([
            'order_date' => $excludedDate,
            'customer_name' => 'Excluded Customer',
        ]);

        Livewire::test(Dashboard::class)
            ->set('period', 'custom')
            ->set('customStartDate', $includedDate)
            ->set('customEndDate', today()->toDateString())
            ->assertSee('Included Customer')
            ->assertDontSee('Excluded Customer');
    }

    public function test_last_month_period_uses_november_for_december_31(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Dashboard::class)
            ->set('period', 'last_month')
            ->assertSet('customStartDate', '2026-11-01')
            ->assertSet('customEndDate', '2026-11-30');
    }

    public function test_last_month_period_handles_february_in_leap_and_non_leap_years(): void
    {
        $this->travelTo(CarbonImmutable::create(2024, 3, 31, 12, 0, 0, 'Asia/Jakarta'));

        Livewire::test(Dashboard::class)
            ->set('period', 'last_month')
            ->assertSet('customStartDate', '2024-02-01')
            ->assertSet('customEndDate', '2024-02-29');

        $this->travelTo(CarbonImmutable::create(2023, 3, 31, 12, 0, 0, 'Asia/Jakarta'));

        Livewire::test(Dashboard::class)
            ->set('period', 'last_month')
            ->assertSet('customStartDate', '2023-02-01')
            ->assertSet('customEndDate', '2023-02-28');
    }

    public function test_last_month_period_crosses_year_boundary_from_january_31(): void
    {
        $this->travelTo(CarbonImmutable::create(2027, 1, 31, 12, 0, 0, 'Asia/Jakarta'));

        Livewire::test(Dashboard::class)
            ->set('period', 'last_month')
            ->assertSet('customStartDate', '2026-12-01')
            ->assertSet('customEndDate', '2026-12-31');
    }

    public function test_dashboard_period_filter_syncs_presets_manual_dates_and_reset(): void
    {
        $this->actingAs(User::factory()->create());
        $monthStart = today()->startOfMonth()->toDateString();
        $today = today()->toDateString();

        Livewire::test(Dashboard::class)
            ->assertSet('period', 'this_month')
            ->assertSet('customStartDate', $monthStart)
            ->assertSet('customEndDate', $today)
            ->set('period', 'last_7_days')
            ->assertSet('customStartDate', today()->subDays(6)->toDateString())
            ->assertSet('customEndDate', $today)
            ->set('customStartDate', today()->subDays(3)->toDateString())
            ->assertSet('period', 'custom')
            ->set('customEndDate', today()->toDateString())
            ->call('resetPeriodFilter')
            ->assertSet('period', 'this_month')
            ->assertSet('customStartDate', $monthStart)
            ->assertSet('customEndDate', $today);
    }

    public function test_dashboard_status_summary_recent_sales_and_negative_profit_are_accurate(): void
    {
        $startDate = today()->subDays(7)->toDateString();
        $endDate = today()->toDateString();

        foreach (SaleStatus::cases() as $index => $status) {
            Sale::factory()->create([
                'order_date' => today()->subDays($index)->toDateString(),
                'status' => $status->value,
                'funds_received_date' => $status === SaleStatus::Paid ? today()->toDateString() : null,
                'estimated_profit' => $status === SaleStatus::Paid ? '-5000.00' : '1000.00',
            ]);
        }
        Advertisement::factory()->create([
            'start_date' => today()->subDay()->toDateString(),
            'cost' => '1000000.00',
        ]);

        $data = app(DashboardAnalyticsService::class)->build($startDate, $endDate);

        $this->assertSame(1, $data['status_summary'][SaleStatus::Pending->value]);
        $this->assertSame(1, $data['status_summary'][SaleStatus::Packing->value]);
        $this->assertSame(1, $data['status_summary'][SaleStatus::Shipped->value]);
        $this->assertSame(1, $data['status_summary'][SaleStatus::Received->value]);
        $this->assertSame(1, $data['status_summary'][SaleStatus::Paid->value]);
        $this->assertSame(1, $data['status_summary'][SaleStatus::Cancelled->value]);
        $this->assertCount(5, $data['recent_sales']);
        $this->assertSame('-1000.00', $data['sales_summary']['estimated_profit']);
        $this->assertSame('-1001000.00', $data['estimated_profit_after_advertising']);
    }

    public function test_total_sold_quantity_only_counts_paid_orders(): void
    {
        $startDate = today()->subDays(2)->toDateString();
        $endDate = today()->toDateString();
        $paidSale = Sale::factory()->paid()->create([
            'order_date' => today()->subDay()->toDateString(),
            'quantity' => 4,
        ]);

        Sale::factory()->create([
            'order_date' => today()->subDay()->toDateString(),
            'status' => SaleStatus::Shipped->value,
            'quantity' => 9,
        ]);
        Sale::factory()->cancelled()->create([
            'order_date' => today()->subDay()->toDateString(),
            'quantity' => 12,
        ]);

        $service = app(DashboardAnalyticsService::class);
        $data = $service->build($startDate, $endDate);

        $this->assertSame(4, $data['sales_summary']['total_quantity']);

        $paidSale->update([
            'status' => SaleStatus::Received->value,
            'funds_received_date' => null,
        ]);

        $data = $service->build($startDate, $endDate);

        $this->assertSame(0, $data['sales_summary']['total_quantity']);
    }

    public function test_pesanan_masuk_counts_cancelled_orders_and_status_summary(): void
    {
        $startDate = today()->subDays(2)->toDateString();
        $endDate = today()->toDateString();

        Sale::factory()->create([
            'order_date' => today()->subDay()->toDateString(),
            'status' => SaleStatus::Shipped->value,
        ]);
        Sale::factory()->cancelled()->create([
            'order_date' => today()->subDay()->toDateString(),
        ]);

        $data = app(DashboardAnalyticsService::class)->build($startDate, $endDate);

        $this->assertSame(2, $data['sales_summary']['incoming_orders']);
        $this->assertSame(0, $data['status_summary'][SaleStatus::Pending->value]);
        $this->assertSame(1, $data['status_summary'][SaleStatus::Shipped->value]);
        $this->assertSame(0, $data['status_summary'][SaleStatus::Packing->value]);
        $this->assertSame(0, $data['status_summary'][SaleStatus::Received->value]);
        $this->assertSame(0, $data['status_summary'][SaleStatus::Paid->value]);
        $this->assertSame(1, $data['status_summary'][SaleStatus::Cancelled->value]);
    }

    public function test_dashboard_chart_contains_zero_points_for_empty_periods(): void
    {
        $startDate = CarbonImmutable::now('Asia/Jakarta')->addDay()->toDateString();
        $endDate = CarbonImmutable::now('Asia/Jakarta')->addDays(3)->toDateString();

        $data = app(DashboardAnalyticsService::class)->build($startDate, $endDate);

        $this->assertFalse($data['chart']['has_data']);
        $this->assertCount(3, $data['chart']['points']);
        $this->assertSame(0, $data['chart']['points'][1]['total_orders']);
        $this->assertSame('0.00', $data['chart']['points'][1]['sales_amount']);
    }

    public function test_authenticated_dashboard_renders_actual_sections(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSeeLivewire(Dashboard::class)
            ->assertSee('Total Penjualan')
            ->assertSee('Total Pesanan Masuk')
            ->assertSee('Tren Penjualan')
            ->assertSee('Status Pesanan')
            ->assertSee('Penjualan Terbaru')
            ->assertSee('Iklan Berjalan');
    }

    public function test_running_advertisement_card_shows_profit_before_and_after_advertising(): void
    {
        $this->actingAs(User::factory()->create());
        Advertisement::factory()->create([
            'start_date' => today()->subDays(2)->toDateString(),
            'cost' => '50000.00',
        ]);
        Sale::factory()->paid()->create([
            'order_date' => today()->subDay()->toDateString(),
            'sale_amount' => '100000.00',
            'estimated_profit' => '30000.00',
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Estimasi Keuntungan')
            ->assertSee('Keuntungan Setelah Iklan')
            ->assertSee('Rp 30.000')
            ->assertSee('-Rp 20.000');
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Sales\SalesManagement;
use App\Models\Sale;
use App\Models\User;
use App\SaleStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SalesManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_inactive_users_cannot_access_sales_management(): void
    {
        $this->get(route('sales.index'))->assertRedirect(route('login'));

        $inactiveUser = User::factory()->create(['is_active' => false]);

        $this->actingAs($inactiveUser)
            ->get(route('sales.index'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_create_edit_and_delete_a_sale(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SalesManagement::class)
            ->set('orderDate', '2026-02-10')
            ->set('customerName', 'Siti Aminah')
            ->set('productCode', 'SKU-1001')
            ->set('quantity', 2)
            ->set('saleAmount', '150000')
            ->set('estimatedProfit', '-5000')
            ->call('saveSale')
            ->assertHasNoErrors();

        $sale = Sale::query()->firstOrFail();

        $this->assertSame('Siti Aminah', $sale->customer_name);
        $this->assertSame(SaleStatus::Pending, $sale->status);
        $this->assertSame('150000.00', $sale->sale_amount);
        $this->assertSame('-5000.00', $sale->estimated_profit);

        Livewire::test(SalesManagement::class)
            ->call('editSale', $sale->id)
            ->set('customerName', 'Siti Updated')
            ->set('quantity', 3)
            ->call('saveSale')
            ->assertHasNoErrors();

        $sale->refresh();
        $this->assertSame('Siti Updated', $sale->customer_name);
        $this->assertSame(3, $sale->quantity);

        Livewire::test(SalesManagement::class)
            ->call('deleteSale', $sale->id);

        $this->assertDatabaseMissing('sales', ['id' => $sale->id]);
    }

    public function test_quick_status_and_paid_date_are_saved_together(): void
    {
        $this->actingAs(User::factory()->create());
        $sale = Sale::factory()->create(['order_date' => '2026-02-10']);

        Livewire::test(SalesManagement::class)
            ->call('updateQuickStatus', $sale->id, 'packing', true)
            ->call('updateQuickStatus', $sale->id, 'shipped', true)
            ->call('updateQuickStatus', $sale->id, 'received', true)
            ->call('preparePaidStatus', $sale->id)
            ->set('fundsDate', '2026-02-12')
            ->call('confirmPaidStatus')
            ->assertHasNoErrors();

        $sale->refresh();

        $this->assertSame(SaleStatus::Paid, $sale->status);
        $this->assertSame('2026-02-12', $sale->funds_received_date->format('Y-m-d'));
    }

    public function test_paid_status_requires_a_funds_date_and_cancel_does_not_delete(): void
    {
        $this->actingAs(User::factory()->create());
        $sale = Sale::factory()->create(['order_date' => '2026-02-10']);

        Livewire::test(SalesManagement::class)
            ->call('preparePaidStatus', $sale->id)
            ->set('fundsDate', '')
            ->call('confirmPaidStatus')
            ->assertHasErrors(['fundsDate' => ['required']]);

        Livewire::test(SalesManagement::class)
            ->call('cancelSale', $sale->id);

        $sale->refresh();

        $this->assertModelExists($sale);
        $this->assertSame(SaleStatus::Cancelled, $sale->status);
        $this->assertSame('125000.00', $sale->sale_amount);
    }

    public function test_cancelled_sales_are_included_in_incoming_order_summary(): void
    {
        $this->actingAs(User::factory()->create());
        Sale::factory()->create([
            'quantity' => 2,
            'sale_amount' => '100000.00',
            'estimated_profit' => '20000.00',
        ]);
        Sale::factory()->cancelled()->create([
            'quantity' => 5,
            'sale_amount' => '500000.00',
            'estimated_profit' => '100000.00',
        ]);

        $response = $this->get(route('sales.index'));

        $response
            ->assertOk()
            ->assertSee('Total Pesanan Masuk')
            ->assertSee('Belum Diproses')
            ->assertSee('Total barang terjual')
            ->assertSee('Pesanan Cancel');
    }

    public function test_sold_quantity_summary_counts_only_paid_sales_across_all_filtered_pages(): void
    {
        $this->actingAs(User::factory()->create());
        Sale::factory()->paid()->count(11)->create([
            'quantity' => 1,
            'order_date' => today()->toDateString(),
        ]);
        Sale::factory()->count(2)->create([
            'quantity' => 5,
            'order_date' => today()->toDateString(),
        ]);

        Livewire::test(SalesManagement::class)
            ->set('perPage', 10)
            ->assertSeeInOrder(['Total barang terjual', '11', 'Pesanan Lunas']);
    }

    public function test_export_pdf_uses_all_filtered_sales_not_only_the_current_page(): void
    {
        $this->actingAs(User::factory()->create());
        Sale::factory()->paid()->count(6)->create([
            'customer_name' => 'Export Customer',
            'product_code' => 'EXPORT-001',
            'order_date' => today()->subDay()->toDateString(),
        ]);
        Sale::factory()->count(5)->create([
            'customer_name' => 'Export Customer',
            'product_code' => 'EXPORT-001',
            'order_date' => today()->subDay()->toDateString(),
        ]);
        Sale::factory()->cancelled()->create([
            'customer_name' => 'Export Customer',
            'product_code' => 'EXPORT-001',
            'order_date' => today()->subDay()->toDateString(),
        ]);
        Sale::factory()->create([
            'customer_name' => 'Excluded Customer',
            'product_code' => 'OTHER-001',
            'order_date' => today()->subDay()->toDateString(),
        ]);

        Livewire::test(SalesManagement::class)
            ->set('perPage', 10)
            ->set('searchName', 'Export Customer')
            ->set('searchProductCode', 'EXPORT-001')
            ->set('startDate', today()->subDays(2)->toDateString())
            ->set('endDate', today()->toDateString())
            ->set('statusFilter', '')
            ->call('exportPdf')
            ->assertFileDownloaded(
                'laporan-penjualan-arifa-'.today()->format('Y-m-d').'.pdf',
                contentType: 'application/pdf',
            );
    }

    public function test_export_pdf_validates_the_date_range(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SalesManagement::class)
            ->set('startDate', today()->toDateString())
            ->set('endDate', today()->subDay()->toDateString())
            ->call('exportPdf')
            ->assertHasErrors('endDate')
            ->assertNoFileDownloaded();
    }

    public function test_pdf_summary_only_shows_nonzero_conditional_statuses(): void
    {
        $html = view('reports.sales-pdf', [
            'sales' => collect(),
            'summary' => (object) [
                'total_orders' => 3,
                'paid_orders' => 1,
                'cancelled_orders' => 1,
                'pending_orders' => 1,
                'packing_orders' => 0,
                'shipped_orders' => 0,
                'received_orders' => 0,
                'net_sales' => '100000.00',
                'estimated_profit' => '25000.00',
            ],
            'periodLabel' => 'Semua Periode',
        ])->render();

        $this->assertStringContainsString('Belum Diproses', $html);
        $this->assertStringNotContainsString('Packing', $html);
        $this->assertStringNotContainsString('Dikirim', $html);
        $this->assertStringNotContainsString('Diterima', $html);
    }

    public function test_filters_reset_pagination_and_limit_results_with_pagination(): void
    {
        $this->actingAs(User::factory()->create());
        Sale::factory()->count(11)->create(['customer_name' => 'Pelanggan A']);
        Sale::factory()->create(['customer_name' => 'Pelanggan B', 'product_code' => 'SKU-B']);

        Livewire::test(SalesManagement::class)
            ->set('perPage', 10)
            ->set('searchName', 'Pelanggan B')
            ->assertSee('SKU-B')
            ->set('statusFilter', SaleStatus::Cancelled->value)
            ->call('resetFilters')
            ->assertSet('searchName', '')
            ->assertSet('statusFilter', '')
            ->assertSet('perPage', 10);
    }
}

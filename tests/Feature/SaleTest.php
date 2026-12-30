<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\SaleStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_is_created_with_pending_status_and_decimal_values(): void
    {
        $sale = Sale::factory()->create([
            'order_date' => '2026-01-15',
            'quantity' => 2,
            'sale_amount' => '150000.00',
            'estimated_profit' => '-5000.00',
        ]);

        $this->assertModelExists($sale);
        $this->assertSame(SaleStatus::Pending, $sale->status);
        $this->assertSame('150000.00', $sale->sale_amount);
        $this->assertSame('-5000.00', $sale->estimated_profit);
        $this->assertDatabaseHas('sales', [
            'id' => $sale->id,
            'status' => SaleStatus::Pending->value,
            'sale_amount' => '150000.00',
            'estimated_profit' => '-5000.00',
        ]);
    }

    public function test_sale_status_enum_provides_indonesian_labels(): void
    {
        $labels = collect(SaleStatus::cases())
            ->mapWithKeys(fn (SaleStatus $status): array => [$status->value => $status->label()])
            ->all();

        $this->assertSame([
            'pending' => 'Belum Diproses',
            'packing' => 'Packing',
            'shipped' => 'Dikirim',
            'received' => 'Diterima',
            'paid' => 'Lunas',
            'cancelled' => 'Cancel',
        ], $labels);
    }

    public function test_date_range_scope_is_inclusive(): void
    {
        $before = Sale::factory()->create(['order_date' => '2026-01-01']);
        $inside = Sale::factory()->create(['order_date' => '2026-01-15']);
        $after = Sale::factory()->create(['order_date' => '2026-02-01']);

        $result = Sale::dateRange('2026-01-01', '2026-01-31')->pluck('id')->all();

        $this->assertSame([$before->id, $inside->id], $result);
        $this->assertNotContains($after->id, $result);
    }

    public function test_status_and_exclude_cancelled_scopes_are_reusable(): void
    {
        $paid = Sale::factory()->paid()->create();
        $cancelled = Sale::factory()->cancelled()->create();
        $pending = Sale::factory()->create();

        $this->assertSame([$paid->id], Sale::status(SaleStatus::Paid)->pluck('id')->all());
        $this->assertSame(
            [$paid->id, $pending->id],
            Sale::excludeCancelled()->orderBy('id')->pluck('id')->all(),
        );
        $this->assertNotContains($cancelled->id, Sale::excludeCancelled()->pluck('id')->all());
    }

    public function test_paid_sale_requires_a_consistent_funds_received_date(): void
    {
        $missingFundsDate = Validator::make([
            'order_date' => '2026-01-15',
            'customer_name' => 'Customer',
            'product_code' => 'SKU-0001',
            'quantity' => 1,
            'sale_amount' => '100000.00',
            'estimated_profit' => '10000.00',
            'status' => SaleStatus::Paid->value,
        ], Sale::validationRules());

        $nonPaidWithFundsDate = Validator::make([
            'order_date' => '2026-01-15',
            'customer_name' => 'Customer',
            'product_code' => 'SKU-0001',
            'quantity' => 1,
            'sale_amount' => '100000.00',
            'estimated_profit' => '10000.00',
            'status' => SaleStatus::Packing->value,
            'funds_received_date' => '2026-01-15',
        ], Sale::validationRules());

        $beforeOrderDate = Validator::make([
            'order_date' => '2026-01-15',
            'customer_name' => 'Customer',
            'product_code' => 'SKU-0001',
            'quantity' => 1,
            'sale_amount' => '100000.00',
            'estimated_profit' => '10000.00',
            'status' => SaleStatus::Paid->value,
            'funds_received_date' => '2026-01-14',
        ], Sale::validationRules());

        $validPaidSale = Validator::make([
            'order_date' => '2026-01-15',
            'customer_name' => 'Customer',
            'product_code' => 'SKU-0001',
            'quantity' => 1,
            'sale_amount' => '100000.00',
            'estimated_profit' => '-10000.00',
            'status' => SaleStatus::Paid->value,
            'funds_received_date' => '2026-01-16',
        ], Sale::validationRules());

        $this->assertTrue($missingFundsDate->fails());
        $this->assertTrue($nonPaidWithFundsDate->fails());
        $this->assertTrue($beforeOrderDate->fails());
        $this->assertTrue($validPaidSale->passes());
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Advertising\AdvertisingManagement;
use App\Models\Advertisement;
use App\Models\Sale;
use App\Models\User;
use App\SaleStatus;
use App\Services\AdvertisingPerformanceCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdvertisingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_inactive_users_cannot_access_advertisements(): void
    {
        $this->get(route('advertisements.index'))->assertRedirect(route('login'));

        $inactiveUser = User::factory()->create(['is_active' => false]);

        $this->actingAs($inactiveUser)
            ->get(route('advertisements.index'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_create_edit_and_delete_an_advertisement(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(AdvertisingManagement::class)
            ->set('advertisementName', 'Campaign Januari')
            ->set('advertisementStartDate', today()->subDays(5)->toDateString())
            ->set('advertisementCost', '250000')
            ->call('saveAdvertisement')
            ->assertHasNoErrors();

        $advertisement = Advertisement::query()->firstOrFail();

        $this->assertSame('Campaign Januari', $advertisement->name);
        $this->assertTrue($advertisement->isRunning());
        $this->assertSame('250000.00', $advertisement->cost);

        Livewire::test(AdvertisingManagement::class)
            ->call('editAdvertisement', $advertisement->id)
            ->set('advertisementName', 'Campaign Januari Updated')
            ->set('advertisementCost', '275000')
            ->call('saveAdvertisement')
            ->assertHasNoErrors();

        $advertisement->refresh();
        $this->assertSame('Campaign Januari Updated', $advertisement->name);
        $this->assertSame('275000.00', $advertisement->cost);

        Livewire::test(AdvertisingManagement::class)
            ->call('deleteAdvertisement', $advertisement->id);

        $this->assertDatabaseMissing('advertisements', ['id' => $advertisement->id]);
    }

    public function test_overlapping_periods_are_rejected_and_adjacent_periods_are_allowed(): void
    {
        $this->actingAs(User::factory()->create());
        $startDate = today()->subDays(10)->toDateString();
        $endDate = today()->subDays(5)->toDateString();

        Advertisement::factory()->create([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        Livewire::test(AdvertisingManagement::class)
            ->set('advertisementStartDate', $endDate)
            ->set('advertisementCost', '100000')
            ->call('saveAdvertisement')
            ->assertHasErrors('advertisementStartDate');

        Livewire::test(AdvertisingManagement::class)
            ->set('advertisementStartDate', today()->subDays(4)->toDateString())
            ->set('advertisementCost', '100000')
            ->call('saveAdvertisement')
            ->assertHasNoErrors();

        $this->assertCount(2, Advertisement::all());
    }

    public function test_only_one_running_advertisement_is_allowed(): void
    {
        $this->actingAs(User::factory()->create());
        Advertisement::factory()->create(['start_date' => today()->subDays(2)->toDateString()]);

        Livewire::test(AdvertisingManagement::class)
            ->set('advertisementStartDate', today()->toDateString())
            ->set('advertisementCost', '100000')
            ->call('saveAdvertisement')
            ->assertHasErrors('advertisementStartDate');

        $this->assertCount(1, Advertisement::all());
    }

    public function test_edit_excludes_the_current_advertisement_from_overlap_validation(): void
    {
        $this->actingAs(User::factory()->create());
        $advertisement = Advertisement::factory()->finished()->create([
            'start_date' => today()->subDays(10)->toDateString(),
        ]);

        $component = Livewire::test(AdvertisingManagement::class)
            ->call('editAdvertisement', $advertisement->id)
            ->assertSet('advertisementStartDate', $advertisement->start_date->toDateString())
            ->assertSet('advertisementEndDate', $advertisement->end_date->toDateString())
            ->set('advertisementName', 'Corrected name')
            ->set('advertisementStartDate', $advertisement->start_date->toDateString())
            ->set('advertisementEndDate', $advertisement->end_date->toDateString())
            ->call('saveAdvertisement');

        $component->assertHasNoErrors();

        $this->assertSame('Corrected name', $advertisement->refresh()->name);
    }

    public function test_finish_advertisement_saves_end_date_and_corrected_cost(): void
    {
        $this->actingAs(User::factory()->create());
        $advertisement = Advertisement::factory()->create([
            'start_date' => today()->subDays(2)->toDateString(),
        ]);

        Livewire::test(AdvertisingManagement::class)
            ->call('openFinishModal', $advertisement->id)
            ->assertSet('finishCost', '150000.00')
            ->assertSet('finishDate', today()->toDateString())
            ->set('finishDate', today()->toDateString())
            ->set('finishCost', '225000')
            ->call('finishAdvertisement')
            ->assertHasNoErrors();

        $advertisement->refresh();

        $this->assertFalse($advertisement->isRunning());
        $this->assertSame(today()->toDateString(), $advertisement->end_date->toDateString());
        $this->assertSame('225000.00', $advertisement->cost);
        $this->assertSame(3, $advertisement->durationDays());
    }

    public function test_finished_advertisement_cannot_be_made_running_through_edit(): void
    {
        $this->actingAs(User::factory()->create());
        $advertisement = Advertisement::factory()->finished()->create([
            'start_date' => today()->subDays(5)->toDateString(),
        ]);

        Livewire::test(AdvertisingManagement::class)
            ->call('editAdvertisement', $advertisement->id)
            ->set('advertisementEndDate', null)
            ->call('saveAdvertisement')
            ->assertHasNoErrors();

        $this->assertNotNull($advertisement->refresh()->end_date);
    }

    public function test_filters_and_pagination_use_database_queries(): void
    {
        $this->actingAs(User::factory()->create());
        Advertisement::factory()->count(11)->create(['name' => 'Campaign A']);
        Advertisement::factory()->finished()->create(['name' => 'Campaign B']);

        Livewire::test(AdvertisingManagement::class)
            ->set('perPage', 10)
            ->set('searchName', 'Campaign B')
            ->assertSee('Campaign B')
            ->assertSee('Status Iklan')
            ->assertSee('Status Penjualan')
            ->assertSee('Semua Pesanan (Non-Cancel)')
            ->set('statusFilter', 'finished')
            ->assertSee('Campaign B')
            ->call('resetFilters')
            ->assertSet('searchName', '')
            ->assertSet('statusFilter', '')
            ->assertSet('perPage', 10);
    }

    public function test_date_range_filter_includes_overlapping_running_and_finished_advertisements(): void
    {
        $this->actingAs(User::factory()->create());
        Advertisement::factory()->finished()->create([
            'name' => 'Ends Before Range',
            'start_date' => today()->subDays(10)->toDateString(),
            'end_date' => today()->subDays(6)->toDateString(),
        ]);
        Advertisement::factory()->finished()->create([
            'name' => 'Overlaps Start',
            'start_date' => today()->subDays(7)->toDateString(),
            'end_date' => today()->subDays(3)->toDateString(),
        ]);
        Advertisement::factory()->finished()->create([
            'name' => 'Overlaps End',
            'start_date' => today()->subDays(2)->toDateString(),
            'end_date' => today()->toDateString(),
        ]);
        Advertisement::factory()->create([
            'name' => 'Still Running',
            'start_date' => today()->subDays(1)->toDateString(),
        ]);
        Advertisement::factory()->finished()->create([
            'name' => 'Starts After Range',
            'start_date' => today()->addDay()->toDateString(),
            'end_date' => today()->addDays(2)->toDateString(),
        ]);

        Livewire::test(AdvertisingManagement::class)
            ->set('filterStartDate', today()->subDays(5)->toDateString())
            ->set('filterEndDate', today()->subDay()->toDateString())
            ->assertSee('Overlaps Start')
            ->assertSee('Overlaps End')
            ->assertSee('Still Running')
            ->assertDontSee('Ends Before Range')
            ->assertDontSee('Starts After Range');
    }

    public function test_invalid_date_range_is_rejected_and_reset_clears_both_dates(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(AdvertisingManagement::class)
            ->set('filterStartDate', today()->toDateString())
            ->set('filterEndDate', today()->subDay()->toDateString())
            ->assertHasErrors('filterEndDate')
            ->call('resetFilters')
            ->assertSet('filterStartDate', null)
            ->assertSet('filterEndDate', null)
            ->assertHasNoErrors();
    }

    public function test_advertising_summary_aggregates_all_filtered_advertisements_without_duplicating_costs(): void
    {
        $this->actingAs(User::factory()->create());
        $firstAdvertisement = Advertisement::factory()->finished()->create([
            'start_date' => today()->subDays(10)->toDateString(),
            'end_date' => today()->subDays(6)->toDateString(),
            'cost' => '100000.00',
        ]);
        Advertisement::factory()->finished()->create([
            'start_date' => today()->subDays(5)->toDateString(),
            'end_date' => today()->subDay()->toDateString(),
            'cost' => '100000.00',
        ]);
        Sale::factory()->paid()->create([
            'order_date' => today()->subDays(7)->toDateString(),
            'sale_amount' => '100000.00',
            'estimated_profit' => '30000.00',
        ]);
        Sale::factory()->create([
            'order_date' => today()->subDays(3)->toDateString(),
            'status' => SaleStatus::Pending->value,
            'sale_amount' => '50000.00',
            'estimated_profit' => '10000.00',
        ]);

        $calculator = app(AdvertisingPerformanceCalculator::class);
        $filteredAdvertisements = Advertisement::query();
        $summary = $calculator->summaryForAdvertisements($filteredAdvertisements, SaleStatus::Paid->value);

        $this->assertSame('200000.00', $summary['total_advertising_cost']);
        $this->assertSame(1, $summary['total_orders']);
        $this->assertSame('100000.00', $summary['total_sales_amount']);
        $this->assertSame('30000.00', $summary['estimated_profit']);
        $this->assertSame('-170000.00', $summary['estimated_profit_after_advertising']);

        $allStatusesSummary = $calculator->summaryForAdvertisements($filteredAdvertisements, null);

        $this->assertSame('200000.00', $allStatusesSummary['total_advertising_cost']);
        $this->assertSame(2, $allStatusesSummary['total_orders']);
        $this->assertSame('150000.00', $allStatusesSummary['total_sales_amount']);

        $this->assertTrue($firstAdvertisement->exists);
    }

    public function test_invalid_advertisement_period_is_indicated_and_duration_is_not_negative(): void
    {
        $this->actingAs(User::factory()->create());
        $advertisement = Advertisement::factory()->create([
            'start_date' => today()->subDays(10)->toDateString(),
            'end_date' => today()->subDays(20)->toDateString(),
        ]);

        $this->assertTrue($advertisement->hasInvalidPeriod());
        $this->assertSame(0, $advertisement->durationDays());

        Livewire::test(AdvertisingManagement::class)
            ->assertSee('Periode tidak valid');
    }

    public function test_invalid_advertisement_period_is_rejected_when_saved(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(AdvertisingManagement::class)
            ->set('advertisementStartDate', today()->subDays(2)->toDateString())
            ->set('advertisementEndDate', today()->subDays(3)->toDateString())
            ->set('advertisementCost', '100000')
            ->call('saveAdvertisement')
            ->assertHasErrors('advertisementEndDate');
    }
}

<?php

namespace App\Livewire\Advertising;

use App\Livewire\Concerns\HasMarketplacePlatform;
use App\Models\Advertisement;
use App\SaleStatus;
use App\Services\AdvertisingPerformanceCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class AdvertisingManagement extends Component
{
    use HasMarketplacePlatform;
    use WithPagination;

    public string $searchName = '';

    public ?string $filterStartDate = null;

    public ?string $filterEndDate = null;

    public string $statusFilter = '';

    public string $salesStatusFilter = SaleStatus::Paid->value;

    public int $perPage = 10;

    public ?int $editingAdvertisementId = null;

    public bool $editingFinishedAdvertisement = false;

    public ?string $advertisementName = null;

    public string $advertisementStartDate = '';

    public ?string $advertisementEndDate = null;

    public string $advertisementCost = '0';

    public ?int $finishingAdvertisementId = null;

    public string $finishDate = '';

    public string $finishCost = '0';

    public function mount(?string $platform = null): void
    {
        $this->initializeMarketplacePlatform($platform);
    }

    public function render(AdvertisingPerformanceCalculator $performanceCalculator): View
    {
        $platform = $this->marketplacePlatform();
        $advertisements = $this->filteredAdvertisementsQuery()
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate($this->perPage);

        return view('livewire.advertising.advertising-management', [
            'advertisements' => $advertisements,
            'summary' => $performanceCalculator->summaryForAdvertisements(
                $this->filteredAdvertisementsQuery(),
                $this->normalizedSalesStatusFilter(),
            ),
            'performances' => $performanceCalculator->forAdvertisements(
                $advertisements->getCollection(),
                $this->normalizedSalesStatusFilter(),
            ),
            'salesStatuses' => array_values(array_filter(
                SaleStatus::cases(),
                fn (SaleStatus $status): bool => $status !== SaleStatus::Cancelled,
            )),
        ])->layout('components.layouts.app', ['title' => 'Iklan '.$platform->label()]);
    }

    public function openCreateModal(): void
    {
        $this->authorizeActiveUser();
        $this->resetAdvertisementForm();
        $this->dispatch('open-advertisement-form');
    }

    public function editAdvertisement(int $advertisementId): void
    {
        $this->authorizeActiveUser();

        $advertisement = $this->findAdvertisementOrFail($advertisementId);
        $this->editingAdvertisementId = $advertisement->id;
        $this->editingFinishedAdvertisement = ! $advertisement->isRunning();
        $this->advertisementName = $advertisement->name;
        $this->advertisementStartDate = $advertisement->start_date->format('Y-m-d');
        $this->advertisementEndDate = $advertisement->end_date?->format('Y-m-d');
        $this->advertisementCost = $advertisement->cost;
        $this->resetValidation();
        $this->dispatch('open-advertisement-form');
    }

    public function saveAdvertisement(): void
    {
        $this->authorizeActiveUser();

        $existingAdvertisement = $this->editingAdvertisementId
            ? $this->findAdvertisementOrFail($this->editingAdvertisementId)
            : null;

        if ($existingAdvertisement?->end_date !== null && blank($this->advertisementEndDate)) {
            $this->advertisementEndDate = $existingAdvertisement->end_date->format('Y-m-d');
        }

        if ($existingAdvertisement !== null && $existingAdvertisement->end_date === null) {
            $this->advertisementEndDate = null;
        }

        $validated = $this->validate($this->advertisementFormRules(), $this->validationMessages());
        $attributes = [
            'platform' => $this->marketplacePlatform()->value,
            'name' => $validated['advertisementName'] ?: null,
            'start_date' => $validated['advertisementStartDate'],
            'end_date' => $validated['advertisementEndDate'] ?? null,
            'cost' => $validated['advertisementCost'],
        ];
        $overlap = false;

        DB::transaction(function () use (&$overlap, $attributes, $existingAdvertisement): void {
            $this->lockAdvertisementPeriods();
            $overlap = $this->periodsOverlap(
                $attributes['start_date'],
                $attributes['end_date'],
                $existingAdvertisement?->id,
            );

            if ($overlap) {
                return;
            }

            if ($existingAdvertisement) {
                $existingAdvertisement->update($attributes);
            } else {
                Advertisement::create($attributes);
            }
        }, attempts: 3);

        if ($overlap) {
            $this->addError('advertisementStartDate', 'Periode iklan bertabrakan dengan iklan lain.');

            return;
        }

        $message = $existingAdvertisement
            ? 'Iklan berhasil diperbarui.'
            : 'Iklan berhasil ditambahkan.';

        $this->dispatch('close-advertisement-form');
        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: $message);
        $this->resetPage();
        $this->resetAdvertisementForm();
    }

    public function openFinishModal(int $advertisementId): void
    {
        $this->authorizeActiveUser();

        $advertisement = $this->findAdvertisementOrFail($advertisementId);

        if (! $advertisement->isRunning()) {
            return;
        }

        $this->finishingAdvertisementId = $advertisement->id;
        $this->finishDate = CarbonImmutable::now('Asia/Jakarta')->toDateString();
        $this->finishCost = $advertisement->cost;
        $this->resetValidation();
        $this->dispatch('open-finish-advertisement');
    }

    public function finishAdvertisement(): void
    {
        $this->authorizeActiveUser();

        $advertisement = $this->findAdvertisementOrFail($this->finishingAdvertisementId);
        $validated = $this->validate([
            'finishDate' => [
                'required',
                'date',
                'after_or_equal:'.$advertisement->start_date->format('Y-m-d'),
                'before_or_equal:today',
            ],
            'finishCost' => ['required', 'numeric', 'gt:0'],
        ], [
            'finishDate.required' => 'Tanggal selesai wajib dipilih.',
            'finishDate.date' => 'Tanggal selesai tidak valid.',
            'finishDate.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'finishDate.before_or_equal' => 'Tanggal selesai tidak boleh melebihi hari ini.',
            'finishCost.required' => 'Biaya iklan wajib diisi.',
            'finishCost.numeric' => 'Biaya iklan harus berupa angka.',
            'finishCost.gt' => 'Biaya iklan harus lebih besar dari 0.',
        ]);
        $overlap = false;

        DB::transaction(function () use (&$overlap, $advertisement, $validated): void {
            $this->lockAdvertisementPeriods();
            $overlap = $this->periodsOverlap(
                $advertisement->start_date->format('Y-m-d'),
                $validated['finishDate'],
                $advertisement->id,
            );

            if (! $overlap) {
                $advertisement->update([
                    'end_date' => $validated['finishDate'],
                    'cost' => $validated['finishCost'],
                ]);
            }
        }, attempts: 3);

        if ($overlap) {
            $this->addError('finishDate', 'Periode iklan bertabrakan dengan iklan lain.');

            return;
        }

        $this->finishingAdvertisementId = null;
        $this->finishDate = '';
        $this->finishCost = '0';
        $this->dispatch('close-finish-advertisement');
        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: 'Iklan berhasil diselesaikan.');
    }

    public function cancelFinishModal(): void
    {
        $this->resetValidation();
        $this->finishingAdvertisementId = null;
        $this->finishDate = '';
        $this->finishCost = '0';
        $this->dispatch('close-finish-advertisement');
    }

    public function deleteAdvertisement(int $advertisementId): void
    {
        $this->authorizeActiveUser();

        $this->findAdvertisementOrFail($advertisementId)->delete();

        $currentPage = $this->getPage();
        $totalRecords = $this->filteredAdvertisementsQuery()->count();

        if ($currentPage > 1 && (($currentPage - 1) * $this->perPage) >= $totalRecords) {
            $this->setPage($currentPage - 1);
        }

        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: 'Iklan berhasil dihapus.');
    }

    public function resetFilters(): void
    {
        $this->reset(['searchName', 'filterStartDate', 'filterEndDate', 'statusFilter']);
        $this->salesStatusFilter = SaleStatus::Paid->value;
        $this->perPage = 10;
        $this->resetValidation();
        $this->resetPage();
    }

    public function updated(string $propertyName): void
    {
        if (in_array($propertyName, ['searchName', 'filterStartDate', 'filterEndDate', 'statusFilter', 'salesStatusFilter', 'perPage'], true)) {
            $this->resetPage();
        }

        if (in_array($propertyName, ['filterStartDate', 'filterEndDate'], true)) {
            $this->validateFilterDateRange();
        }

        if ($propertyName === 'perPage' && ! in_array($this->perPage, [10, 25, 50], true)) {
            $this->perPage = 10;
        }
    }

    private function filteredAdvertisementsQuery(): Builder
    {
        $query = Advertisement::query()
            ->where('platform', $this->marketplacePlatform()->value);

        if ($this->hasInvalidFilterDateRange()) {
            return $query->whereKey(-1);
        }

        return $query
            ->when($this->searchName !== '', function (Builder $query): void {
                $query->nameLike($this->searchName);
            })
            ->when($this->filterStartDate !== null && $this->filterStartDate !== '', function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->whereNull('end_date')
                        ->orWhereDate('end_date', '>=', $this->filterStartDate);
                });
            })
            ->when($this->filterEndDate !== null && $this->filterEndDate !== '', function (Builder $query): void {
                $query->whereDate('start_date', '<=', $this->filterEndDate);
            })
            ->when($this->statusFilter === 'running', function (Builder $query): void {
                $query->running();
            })
            ->when($this->statusFilter === 'finished', function (Builder $query): void {
                $query->finished();
            });
    }

    private function hasInvalidFilterDateRange(): bool
    {
        return filled($this->filterStartDate)
            && filled($this->filterEndDate)
            && $this->filterEndDate < $this->filterStartDate;
    }

    private function validateFilterDateRange(): void
    {
        $this->resetValidation(['filterStartDate', 'filterEndDate']);

        if ($this->hasInvalidFilterDateRange()) {
            $this->addError('filterEndDate', 'Tanggal akhir tidak boleh sebelum tanggal awal.');
        }
    }

    private function normalizedSalesStatusFilter(): ?string
    {
        if ($this->salesStatusFilter === '') {
            return null;
        }

        return collect(SaleStatus::cases())
            ->reject(fn (SaleStatus $status): bool => $status === SaleStatus::Cancelled)
            ->first(fn (SaleStatus $status): bool => $status->value === $this->salesStatusFilter)
            ?->value ?? SaleStatus::Paid->value;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function advertisementFormRules(): array
    {
        $rules = Advertisement::validationRules();

        return [
            'advertisementName' => $rules['name'],
            'advertisementStartDate' => array_map(
                fn (mixed $rule): mixed => is_string($rule) ? str_replace('start_date', 'advertisementStartDate', $rule) : $rule,
                $rules['start_date'],
            ),
            'advertisementEndDate' => array_map(
                fn (mixed $rule): mixed => is_string($rule)
                    ? str_replace(['start_date', 'end_date'], ['advertisementStartDate', 'advertisementEndDate'], $rule)
                    : $rule,
                $rules['end_date'],
            ),
            'advertisementCost' => $rules['cost'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'advertisementStartDate.required' => 'Tanggal mulai wajib diisi.',
            'advertisementStartDate.before_or_equal' => 'Tanggal mulai tidak boleh melebihi hari ini.',
            'advertisementEndDate.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'advertisementEndDate.before_or_equal' => 'Tanggal selesai tidak boleh melebihi hari ini.',
            'advertisementCost.required' => 'Biaya iklan wajib diisi.',
            'advertisementCost.numeric' => 'Biaya iklan harus berupa angka.',
            'advertisementCost.gt' => 'Biaya iklan harus lebih besar dari 0.',
        ];
    }

    private function resetAdvertisementForm(): void
    {
        $this->resetValidation();
        $this->editingAdvertisementId = null;
        $this->editingFinishedAdvertisement = false;
        $this->advertisementName = null;
        $this->advertisementStartDate = now()->toDateString();
        $this->advertisementEndDate = null;
        $this->advertisementCost = '0';
    }

    private function lockAdvertisementPeriods(): void
    {
        Advertisement::query()
            ->where('platform', $this->marketplacePlatform()->value)
            ->select(['id', 'start_date', 'end_date'])
            ->lockForUpdate()
            ->get();
    }

    private function periodsOverlap(string $startDate, ?string $endDate, ?int $excludedId = null): bool
    {
        return Advertisement::query()
            ->where('platform', $this->marketplacePlatform()->value)
            ->when($excludedId !== null, function (Builder $query) use ($excludedId): void {
                $query->where('id', '!=', $excludedId);
            })
            ->whereDate('start_date', '<=', $endDate ?? '9999-12-31')
            ->where(function (Builder $query) use ($startDate): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $startDate);
            })
            ->exists();
    }

    private function authorizeActiveUser(): void
    {
        abort_unless(Auth::check() && Auth::user()?->is_active, 403);
    }

    private function findAdvertisementOrFail(int $advertisementId): Advertisement
    {
        return Advertisement::query()
            ->whereKey($advertisementId)
            ->where('platform', $this->marketplacePlatform()->value)
            ->firstOrFail();
    }
}

<?php

namespace App\Livewire;

use App\MarketplacePlatform;
use App\Services\DashboardAnalyticsService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Dashboard extends Component
{
    public string $period = 'this_month';

    public string $platformFilter = '';

    public ?string $customStartDate = null;

    public ?string $customEndDate = null;

    public function mount(): void
    {
        $this->setDatesForPeriod();
    }

    public function render(DashboardAnalyticsService $analytics): View
    {
        [$startDate, $endDate] = $this->periodRange();

        return view('livewire.dashboard', [
            'analytics' => $analytics->build($startDate, $endDate, $this->selectedPlatform()),
            'periodStartDate' => $startDate,
            'periodEndDate' => $endDate,
            'periodLabel' => $this->periodLabel($startDate, $endDate),
        ])->layout('components.layouts.app', ['title' => 'Dashboard']);
    }

    public function updatedPeriod(): void
    {
        if ($this->period !== 'custom') {
            $this->setDatesForPeriod();
        }

        $this->resetValidation();
    }

    public function updatedCustomStartDate(): void
    {
        $this->period = 'custom';
        $this->resetValidation();
    }

    public function updatedCustomEndDate(): void
    {
        $this->period = 'custom';
        $this->resetValidation();
    }

    public function resetPeriodFilter(): void
    {
        $this->period = 'this_month';
        $this->platformFilter = '';
        $this->setDatesForPeriod();
        $this->resetValidation();
    }

    public function updatedPlatformFilter(): void
    {
        $this->selectedPlatform();
        $this->resetValidation();
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function periodRange(): array
    {
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();

        if ($this->period === 'custom') {
            return $this->customRange($today);
        }

        return $this->presetRange($today);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function presetRange(CarbonImmutable $today): array
    {
        return match ($this->period) {
            'today' => [$today->toDateString(), $today->toDateString()],
            'yesterday' => [
                $today->subDay()->toDateString(),
                $today->subDay()->toDateString(),
            ],
            'last_7_days' => [
                $today->subDays(6)->toDateString(),
                $today->toDateString(),
            ],
            'last_month' => $this->lastMonthRange($today),
            default => [
                $today->startOfMonth()->toDateString(),
                $today->toDateString(),
            ],
        };
    }

    private function setDatesForPeriod(): void
    {
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        [$startDate, $endDate] = $this->presetRange($today);
        $this->customStartDate = $startDate;
        $this->customEndDate = $endDate;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function customRange(CarbonImmutable $today): array
    {
        if (
            blank($this->customStartDate)
            || blank($this->customEndDate)
            || $this->customStartDate > $this->customEndDate
        ) {
            return [$today->startOfMonth()->toDateString(), $today->toDateString()];
        }

        return [$this->customStartDate, $this->customEndDate];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function lastMonthRange(CarbonImmutable $today): array
    {
        $lastMonth = $today->startOfMonth()->subMonth();

        return [
            $lastMonth->startOfMonth()->toDateString(),
            $lastMonth->endOfMonth()->toDateString(),
        ];
    }

    private function selectedPlatform(): ?MarketplacePlatform
    {
        if ($this->platformFilter === '') {
            return null;
        }

        $platform = MarketplacePlatform::tryFrom($this->platformFilter);

        abort_unless($platform !== null, 422);

        return $platform;
    }

    private function periodLabel(string $startDate, string $endDate): string
    {
        return $startDate === $endDate
            ? CarbonImmutable::parse($startDate)->format('d/m/Y')
            : CarbonImmutable::parse($startDate)->format('d/m/Y').' – '.CarbonImmutable::parse($endDate)->format('d/m/Y');
    }
}

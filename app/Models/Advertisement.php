<?php

namespace App\Models;

use App\MarketplacePlatform;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Database\Factories\AdvertisementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

#[Fillable(['name', 'platform', 'start_date', 'end_date', 'cost'])]
class Advertisement extends Model
{
    /** @use HasFactory<AdvertisementFactory> */
    use HasFactory;

    /**
     * Get validation rules for creating or editing advertisements.
     *
     * @return array<string, array<int, string|Rule>>
     */
    public static function validationRules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date', 'before_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date', 'before_or_equal:today'],
            'cost' => ['required', 'numeric', 'gt:0'],
        ];
    }

    #[Scope]
    protected function running(Builder $query): void
    {
        $query->whereNull('end_date');
    }

    #[Scope]
    protected function finished(Builder $query): void
    {
        $query->whereNotNull('end_date');
    }

    #[Scope]
    protected function nameLike(Builder $query, string $name): void
    {
        $query->where('name', 'like', '%'.$name.'%');
    }

    #[Scope]
    protected function startedOn(Builder $query, CarbonInterface|string $date): void
    {
        $query->whereDate('start_date', Carbon::parse($date)->toDateString());
    }

    public function displayName(): string
    {
        return $this->name ?: 'Iklan '.$this->platform->label();
    }

    public function isRunning(): bool
    {
        return $this->end_date === null;
    }

    public function status(): string
    {
        return $this->isRunning() ? 'Berjalan' : 'Selesai';
    }

    public function durationDays(?CarbonInterface $until = null): int
    {
        if ($this->hasInvalidPeriod()) {
            return 0;
        }

        $endDate = $this->end_date ?? ($until?->copy() ?? today());

        return (int) $this->start_date->diffInDays($endDate) + 1;
    }

    public function hasInvalidPeriod(): bool
    {
        return $this->end_date !== null && $this->start_date->greaterThan($this->end_date);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'platform' => MarketplacePlatform::class,
            'end_date' => 'date',
            'cost' => 'decimal:2',
        ];
    }
}

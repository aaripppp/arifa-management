<?php

namespace App\Models;

use App\MarketplacePlatform;
use App\SaleStatus;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

#[Fillable([
    'order_date',
    'platform',
    'customer_name',
    'product_code',
    'quantity',
    'sale_amount',
    'estimated_profit',
    'status',
    'funds_received_date',
    'notes',
])]
class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => SaleStatus::Pending->value,
    ];

    /**
     * Get the validation rules for creating or updating a sale.
     *
     * The funds date is required only for paid sales, prohibited for all
     * other statuses, and must not precede the order date.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function validationRules(): array
    {
        return [
            'order_date' => ['required', 'date'],
            'customer_name' => ['required', 'string', 'max:255'],
            'product_code' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'sale_amount' => ['required', 'numeric', 'min:0'],
            'estimated_profit' => ['required', 'numeric'],
            'status' => ['nullable', Rule::enum(SaleStatus::class)],
            'funds_received_date' => [
                'nullable',
                'date',
                'required_if:status,paid',
                'prohibited_unless:status,paid',
                'after_or_equal:order_date',
            ],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * Scope sales within an inclusive order date range.
     */
    #[Scope]
    protected function dateRange(Builder $query, CarbonInterface|string $startDate, CarbonInterface|string $endDate): void
    {
        $query->whereBetween('order_date', [
            Carbon::parse($startDate)->toDateString(),
            Carbon::parse($endDate)->toDateString(),
        ]);
    }

    /**
     * Scope sales with the requested status.
     */
    #[Scope]
    protected function status(Builder $query, SaleStatus|string $status): void
    {
        $query->where('status', $status instanceof SaleStatus ? $status->value : $status);
    }

    /**
     * Scope out cancelled sales for revenue and advertising calculations.
     */
    #[Scope]
    protected function excludeCancelled(Builder $query): void
    {
        $query->where('status', '!=', SaleStatus::Cancelled->value);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'platform' => MarketplacePlatform::class,
            'funds_received_date' => 'date',
            'quantity' => 'integer',
            'sale_amount' => 'decimal:2',
            'estimated_profit' => 'decimal:2',
            'status' => SaleStatus::class,
        ];
    }
}

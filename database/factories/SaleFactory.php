<?php

namespace Database\Factories;

use App\MarketplacePlatform;
use App\Models\Sale;
use App\SaleStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'platform' => MarketplacePlatform::Shopee->value,
            'order_date' => fake()->dateTimeBetween('-30 days', 'today')->format('Y-m-d'),
            'customer_name' => fake()->name(),
            'product_code' => 'SKU-'.fake()->unique()->numerify('####'),
            'quantity' => fake()->numberBetween(1, 5),
            'sale_amount' => '125000.00',
            'estimated_profit' => '25000.00',
            'status' => SaleStatus::Pending->value,
            'funds_received_date' => null,
            'notes' => null,
        ];
    }

    /**
     * Indicate that the sale has been paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SaleStatus::Paid->value,
            'funds_received_date' => now()->toDateString(),
        ]);
    }

    /**
     * Indicate that the sale has been cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SaleStatus::Cancelled->value,
            'funds_received_date' => null,
        ]);
    }

    /**
     * Indicate that the sale resulted in a loss.
     */
    public function atLoss(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estimated_profit' => '-5000.00',
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Advertisement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Advertisement>
 */
class AdvertisementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->optional()->company(),
            'start_date' => fake()->dateTimeBetween('-30 days', 'today')->format('Y-m-d'),
            'end_date' => null,
            'cost' => '150000.00',
        ];
    }

    public function finished(): static
    {
        return $this->state([
            'end_date' => today()->toDateString(),
        ]);
    }
}

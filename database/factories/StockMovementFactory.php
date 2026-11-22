<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

class StockMovementFactory extends Factory
{
    protected $model = StockMovement::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'type' => fake()->randomElement(['in', 'out']),
            'qty' => fake()->numberBetween(1, 100),
            'unit_price' => fake()->randomFloat(2, 1000, 500000),
            'date' => fake()->dateBetween('-6 months', 'now'),
            'reference' => fake()->company(),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function in(): static
    {
        return $this->state(fn () => ['type' => 'in']);
    }

    public function out(): static
    {
        return $this->state(fn () => ['type' => 'out']);
    }
}

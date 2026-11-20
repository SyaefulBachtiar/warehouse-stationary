<?php

namespace Database\Factories;

use App\Models\StockIn;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockIn>
 */
class StockInFactory extends Factory
{
    protected $model = StockIn::class;

    public function definition(): array
    {
        static $counter = 1;
        $date = fake()->dateTimeBetween('-3 months', 'now');
        $code = 'IN-' . $date->format('Ymd') . '-' . str_pad($counter++, 4, '0', STR_PAD_LEFT);

        return [
            'code' => $code,
            'supplier_id' => Supplier::inRandomOrder()->first()?->id ?? Supplier::factory(),
            'date' => $date,
            'notes' => fake()->optional()->sentence(),
            'status' => fake()->randomElement(['draft', 'approved']),
            'created_by' => User::inRandomOrder()->first()?->id ?? User::factory(),
            'approved_by' => null,
            'approved_at' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'approved',
            'approved_by' => User::inRandomOrder()->first()?->id ?? User::factory(),
            'approved_at' => fake()->dateTimeBetween($attributes['date'], 'now'),
        ]);
    }
}
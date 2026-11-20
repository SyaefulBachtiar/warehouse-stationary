<?php

namespace Database\Factories;

use App\Models\StockOut;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockOut>
 */
class StockOutFactory extends Factory
{
    protected $model = StockOut::class;

    public function definition(): array
    {
        static $counter = 1;
        $date = fake()->dateTimeBetween('-3 months', 'now');
        $code = 'OUT-' . $date->format('Ymd') . '-' . str_pad($counter++, 4, '0', STR_PAD_LEFT);

        return [
            'code' => $code,
            'customer_id' => Customer::inRandomOrder()->first()?->id ?? Customer::factory(),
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
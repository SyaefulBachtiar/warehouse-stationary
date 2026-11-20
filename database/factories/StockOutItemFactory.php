<?php

namespace Database\Factories;

use App\Models\StockOutItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockOutItem>
 */
class StockOutItemFactory extends Factory
{
    protected $model = StockOutItem::class;

    public function definition(): array
    {
        return [
            'stock_out_id' => \App\Models\StockOut::factory(),
            'product_id' => Product::inRandomOrder()->first()?->id ?? Product::factory(),
            'qty' => fake()->numberBetween(1, 50),
            'unit_price' => fake()->randomFloat(2, 1000, 100000),
        ];
    }
}
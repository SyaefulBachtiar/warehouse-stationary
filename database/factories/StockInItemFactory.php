<?php

namespace Database\Factories;

use App\Models\StockInItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockInItem>
 */
class StockInItemFactory extends Factory
{
    protected $model = StockInItem::class;

    public function definition(): array
    {
        return [
            'stock_in_id' => \App\Models\StockIn::factory(),
            'product_id' => Product::inRandomOrder()->first()?->id ?? Product::factory(),
            'qty' => fake()->numberBetween(1, 100),
            'unit_price' => fake()->randomFloat(2, 1000, 100000),
        ];
    }
}
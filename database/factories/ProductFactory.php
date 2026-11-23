<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        static $skuCounter = 1;
        $sku = 'PRD-'.str_pad($skuCounter++, 5, '0', STR_PAD_LEFT);

        $productNames = [
            'Pulpen Standard', 'Pulpen Gel', 'Pensil 2B', 'Penghapus', 'Penggaris 30cm',
            'Kertas A4 70gsm', 'Kertas A4 80gsm', 'Kertas F4 70gsm', 'Kertas HVS', 'Kertas Foto',
            'Map Plastik', 'Map Kertas', 'Map Clearbook', 'Amplop Coklat', 'Amplop Putih',
            'Tinta Printer Hitam', 'Tinta Printer Warna', 'Catridge Toner', 'Refill Tinta',
            'Spidol Permanen', 'Spidol Whiteboard', 'Stabilo', 'Highlighter', 'Correction Tape',
            'Gunting', 'Gunting Kertas', 'Lem Stik', 'Lem Cair', 'Double Tape',
            'Isi Ulang Stapler', 'Stapler Kecil', 'Stapler Besar', 'Penghapus Papan Tulis',
            'Penghapus Kertas', 'Rautan Pensil', 'Tempat Pensil', 'Clip Kertas', 'Binder Clip',
        ];

        return [
            'sku' => $sku,
            'name' => fake()->unique()->randomElement($productNames),
            'category_id' => Category::inRandomOrder()->first()?->id ?? Category::factory(),
            'unit' => fake()->randomElement(['pcs', 'box', 'rim', 'pack', 'set']),
            'min_stock' => fake()->numberBetween(5, 50),
            'stock' => fake()->numberBetween(0, 200),
            'price' => fake()->randomFloat(2, 1000, 500000),
            'image' => null,
        ];
    }
}

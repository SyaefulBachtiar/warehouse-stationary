<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'ATK', 'Kertas', 'Tinta', 'Perlengkapan', 'Lainnya',
            'Alat Tulis', 'Buku', 'Map', 'Spidol', 'Penghapus'
        ]);
        return [
            'name' => $name,
            'slug' => Str::slug($name) . '-' . fake()->unique()->numberBetween(100, 999),
        ];
    }
}
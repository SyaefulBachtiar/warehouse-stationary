<?php

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\AssetWarehouseProductSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\File;

test('asset warehouse product seeder creates 89 products with valid storage image paths', function () {
    $this->seed(AssetWarehouseProductSeeder::class);

    expect(Product::count())->toBe(89);

    $products = Product::all();
    foreach ($products as $product) {
        expect($product->image)->not->toBeNull();
        expect(File::exists(storage_path('app/private/'.$product->image)))->toBeTrue();
    }
});

test('asset warehouse product seeder is idempotent', function () {
    $this->seed(AssetWarehouseProductSeeder::class);
    $this->seed(AssetWarehouseProductSeeder::class);

    expect(Product::count())->toBe(89);
});

test('database seeder only seeds admin user and asset warehouse products', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::where('username', 'admin')->exists())->toBeTrue()
        ->and(Product::count())->toBe(89)
        ->and(StockMovement::count())->toBe(0);
});

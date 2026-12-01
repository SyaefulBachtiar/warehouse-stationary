<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
        $admin = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Admin Warehouse',
                'email' => 'admin@warehouse.local',
                'password' => bcrypt('password'),
            ]
        );

        // Create master data
        $this->createMasterData();

        // Seed products from assets warehouse
        $this->call(AssetWarehouseProductSeeder::class);

        // Create transactions with stock updates
        $this->createTransactions($admin);
    }

    private function createMasterData(): void
    {
        // Categories
        $categories = [
            ['name' => 'ATK', 'slug' => 'atk'],
            ['name' => 'Kertas', 'slug' => 'kertas'],
            ['name' => 'Tinta & Toner', 'slug' => 'tinta-toner'],
            ['name' => 'Perlengkapan Kantor', 'slug' => 'perlengkapan-kantor'],
            ['name' => 'Lainnya', 'slug' => 'lainnya'],
        ];
        foreach ($categories as $cat) {
            Category::firstOrCreate(['slug' => $cat['slug']], $cat);
        }

        // Suppliers
        $suppliers = [
            ['name' => 'PT Sumber ATK Jaya', 'contact' => '021-5550101', 'address' => 'Jl. Sudirman No. 10, Jakarta'],
            ['name' => 'CV Kertas Nusantara', 'contact' => '021-5550202', 'address' => 'Jl. Thamrin No. 25, Jakarta'],
            ['name' => 'Toko Tinta Mandiri', 'contact' => '021-5550303', 'address' => 'Jl. Gatot Subroto No. 5, Jakarta'],
        ];
        foreach ($suppliers as $sup) {
            Supplier::firstOrCreate(['name' => $sup['name']], $sup);
        }

        // Customers
        $customers = [
            ['name' => 'SDN 01 Jakarta', 'contact' => '021-5551001', 'address' => 'Jl. Merdeka No. 1, Jakarta'],
            ['name' => 'SMP Negeri 5', 'contact' => '021-5551002', 'address' => 'Jl. Pancasila No. 10, Jakarta'],
            ['name' => 'Kantor Camat', 'contact' => '021-5551003', 'address' => 'Jl. Proklamasi No. 3, Jakarta'],
        ];
        foreach ($customers as $cust) {
            Customer::firstOrCreate(['name' => $cust['name']], $cust);
        }

        // Products - use slugs for category
        $products = [
            ['sku' => 'PRD-0001', 'name' => 'Pulpen Standard Hitam', 'category_slug' => 'atk', 'min_stock' => 50, 'price' => 2500],
            ['sku' => 'PRD-0002', 'name' => 'Pulpen Gel Biru', 'category_slug' => 'atk', 'min_stock' => 30, 'price' => 5000],
            ['sku' => 'PRD-0003', 'name' => 'Pensil 2B', 'category_slug' => 'atk', 'min_stock' => 100, 'price' => 1500],
            ['sku' => 'PRD-0004', 'name' => 'Penghapus Putih', 'category_slug' => 'atk', 'min_stock' => 50, 'price' => 2000],
            ['sku' => 'PRD-0005', 'name' => 'Penggaris 30cm', 'category_slug' => 'atk', 'min_stock' => 20, 'price' => 3500],
            ['sku' => 'PRD-0006', 'name' => 'Kertas A4 70gsm', 'category_slug' => 'kertas', 'min_stock' => 20, 'price' => 45000],
            ['sku' => 'PRD-0007', 'name' => 'Kertas A4 80gsm', 'category_slug' => 'kertas', 'min_stock' => 15, 'price' => 55000],
            ['sku' => 'PRD-0008', 'name' => 'Kertas F4 70gsm', 'category_slug' => 'kertas', 'min_stock' => 10, 'price' => 50000],
            ['sku' => 'PRD-0009', 'name' => 'Map Plastik', 'category_slug' => 'perlengkapan-kantor', 'min_stock' => 30, 'price' => 3000],
            ['sku' => 'PRD-0010', 'name' => 'Map Kertas', 'category_slug' => 'perlengkapan-kantor', 'min_stock' => 40, 'price' => 1500],
            ['sku' => 'PRD-0011', 'name' => 'Amplop Coklat', 'category_slug' => 'perlengkapan-kantor', 'min_stock' => 25, 'price' => 12000],
            ['sku' => 'PRD-0012', 'name' => 'Tinta Printer Hitam', 'category_slug' => 'tinta-toner', 'min_stock' => 10, 'price' => 85000],
            ['sku' => 'PRD-0013', 'name' => 'Tinta Printer Warna', 'category_slug' => 'tinta-toner', 'min_stock' => 10, 'price' => 120000],
            ['sku' => 'PRD-0014', 'name' => 'Spidol Permanen', 'category_slug' => 'atk', 'min_stock' => 30, 'price' => 4000],
            ['sku' => 'PRD-0015', 'name' => 'Spidol Whiteboard', 'category_slug' => 'atk', 'min_stock' => 20, 'price' => 6000],
            ['sku' => 'PRD-0016', 'name' => 'Stabilo', 'category_slug' => 'atk', 'min_stock' => 40, 'price' => 3500],
            ['sku' => 'PRD-0017', 'name' => 'Correction Tape', 'category_slug' => 'atk', 'min_stock' => 30, 'price' => 5000],
            ['sku' => 'PRD-0018', 'name' => 'Gunting Kecil', 'category_slug' => 'perlengkapan-kantor', 'min_stock' => 15, 'price' => 12000],
            ['sku' => 'PRD-0019', 'name' => 'Lem Stik', 'category_slug' => 'perlengkapan-kantor', 'min_stock' => 30, 'price' => 8000],
            ['sku' => 'PRD-0020', 'name' => 'Stapler Kecil', 'category_slug' => 'perlengkapan-kantor', 'min_stock' => 10, 'price' => 25000],
        ];

        foreach ($products as $prod) {
            $category = Category::where('slug', $prod['category_slug'])->first();

            Product::firstOrCreate(
                ['sku' => $prod['sku']],
                [
                    'name' => $prod['name'],
                    'category_id' => $category->id,
                    'min_stock' => $prod['min_stock'],
                    'price' => $prod['price'],
                    'stock' => 0,
                    'image' => null,
                ]
            );
        }
    }

    private function createTransactions(User $admin): void
    {
        $products = Product::all();
        $suppliers = Supplier::all();
        $customers = Customer::all();

        // Create 20 StockIn movements (initial stock)
        for ($i = 1; $i <= 20; $i++) {
            $date = now()->subDays(rand(1, 60));
            $product = $products->random();
            $qty = rand(10, 100);
            $unitPrice = $product->price * rand(80, 100) / 100;

            $movement = StockMovement::create([
                'product_id' => $product->id,
                'type' => 'in',
                'qty' => $qty,
                'unit_price' => round($unitPrice, 2),
                'date' => $date,
                'reference' => $suppliers->random()->name,
                'notes' => 'Pembelian rutin bulan '.$date->format('F'),
            ]);

            // Update product stock
            $product->increment('stock', $qty);
        }

        // Create 10 StockOut movements
        for ($i = 1; $i <= 10; $i++) {
            $date = now()->subDays(rand(1, 30));
            $availableProducts = $products->filter(fn ($p) => $p->stock > 0);
            if ($availableProducts->isEmpty()) {
                break;
            }

            $product = $availableProducts->random();
            $maxQty = min($product->stock, 50);
            if ($maxQty <= 0) {
                continue;
            }

            $qty = rand(1, $maxQty);
            $unitPrice = $product->price;

            $movement = StockMovement::create([
                'product_id' => $product->id,
                'type' => 'out',
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'date' => $date,
                'reference' => $customers->random()->name,
                'notes' => 'Pengiriman ke '.$customers->random()->name,
            ]);

            // Update product stock
            $product->decrement('stock', $qty);
        }
    }
}

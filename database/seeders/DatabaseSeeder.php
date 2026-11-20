<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockIn;
use App\Models\StockInItem;
use App\Models\StockOut;
use App\Models\StockOutItem;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
        $admin = User::factory()->create([
            'name' => 'Admin Warehouse',
            'email' => 'admin@warehouse.local',
            'password' => bcrypt('password'),
        ]);

        // Create master data
        $this->createMasterData();
        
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

        // Units
        $units = [
            ['name' => 'Pieces', 'code' => 'pcs'],
            ['name' => 'Box', 'code' => 'box'],
            ['name' => 'Rim', 'code' => 'rim'],
            ['name' => 'Pack', 'code' => 'pack'],
            ['name' => 'Set', 'code' => 'set'],
        ];
        foreach ($units as $unit) {
            Unit::firstOrCreate(['code' => $unit['code']], $unit);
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

        // Products - use slugs for category, codes for unit
        $products = [
            ['sku' => 'PRD-00001', 'name' => 'Pulpen Standard Hitam', 'category_slug' => 'atk', 'unit_code' => 'pcs', 'min_stock' => 50, 'price' => 2500],
            ['sku' => 'PRD-00002', 'name' => 'Pulpen Gel Biru', 'category_slug' => 'atk', 'unit_code' => 'pcs', 'min_stock' => 30, 'price' => 5000],
            ['sku' => 'PRD-00003', 'name' => 'Pensil 2B', 'category_slug' => 'atk', 'unit_code' => 'pcs', 'min_stock' => 100, 'price' => 1500],
            ['sku' => 'PRD-00004', 'name' => 'Penghapus Putih', 'category_slug' => 'atk', 'unit_code' => 'pcs', 'min_stock' => 50, 'price' => 2000],
            ['sku' => 'PRD-00005', 'name' => 'Penggaris 30cm', 'category_slug' => 'atk', 'unit_code' => 'pcs', 'min_stock' => 20, 'price' => 3500],
            ['sku' => 'PRD-00006', 'name' => 'Kertas A4 70gsm', 'category_slug' => 'kertas', 'unit_code' => 'rim', 'min_stock' => 20, 'price' => 45000],
            ['sku' => 'PRD-00007', 'name' => 'Kertas A4 80gsm', 'category_slug' => 'kertas', 'unit_code' => 'rim', 'min_stock' => 15, 'price' => 55000],
            ['sku' => 'PRD-00008', 'name' => 'Kertas F4 70gsm', 'category_slug' => 'kertas', 'unit_code' => 'rim', 'min_stock' => 10, 'price' => 50000],
            ['sku' => 'PRD-00009', 'name' => 'Map Plastik', 'category_slug' => 'perlengkapan-kantor', 'unit_code' => 'pcs', 'min_stock' => 30, 'price' => 3000],
            ['sku' => 'PRD-00010', 'name' => 'Map Kertas', 'category_slug' => 'perlengkapan-kantor', 'unit_code' => 'pcs', 'min_stock' => 40, 'price' => 1500],
            ['sku' => 'PRD-00011', 'name' => 'Amplop Coklat', 'category_slug' => 'perlengkapan-kantor', 'unit_code' => 'pack', 'min_stock' => 25, 'price' => 12000],
            ['sku' => 'PRD-00012', 'name' => 'Tinta Printer Hitam', 'category_slug' => 'tinta-toner', 'unit_code' => 'pcs', 'min_stock' => 10, 'price' => 85000],
            ['sku' => 'PRD-00013', 'name' => 'Tinta Printer Warna', 'category_slug' => 'tinta-toner', 'unit_code' => 'pcs', 'min_stock' => 10, 'price' => 120000],
            ['sku' => 'PRD-00014', 'name' => 'Spidol Permanen', 'category_slug' => 'atk', 'unit_code' => 'pcs', 'min_stock' => 30, 'price' => 4000],
            ['sku' => 'PRD-00015', 'name' => 'Spidol Whiteboard', 'category_slug' => 'atk', 'unit_code' => 'pcs', 'min_stock' => 20, 'price' => 6000],
            ['sku' => 'PRD-00016', 'name' => 'Stabilo', 'category_slug' => 'atk', 'unit_code' => 'pcs', 'min_stock' => 40, 'price' => 3500],
            ['sku' => 'PRD-00017', 'name' => 'Correction Tape', 'category_slug' => 'atk', 'unit_code' => 'pcs', 'min_stock' => 30, 'price' => 5000],
            ['sku' => 'PRD-00018', 'name' => 'Gunting Kecil', 'category_slug' => 'perlengkapan-kantor', 'unit_code' => 'pcs', 'min_stock' => 15, 'price' => 12000],
            ['sku' => 'PRD-00019', 'name' => 'Lem Stik', 'category_slug' => 'perlengkapan-kantor', 'unit_code' => 'pcs', 'min_stock' => 30, 'price' => 8000],
            ['sku' => 'PRD-00020', 'name' => 'Stapler Kecil', 'category_slug' => 'perlengkapan-kantor', 'unit_code' => 'pcs', 'min_stock' => 10, 'price' => 25000],
        ];

        foreach ($products as $prod) {
            $category = Category::where('slug', $prod['category_slug'])->first();
            $unit = Unit::where('code', $prod['unit_code'])->first();
            
            Product::firstOrCreate(
                ['sku' => $prod['sku']],
                [
                    'name' => $prod['name'],
                    'category_id' => $category->id,
                    'unit_id' => $unit->id,
                    'min_stock' => $prod['min_stock'],
                    'price' => $prod['price'],
                    'image' => null,
                ]
            );
        }

        // Initialize stock for all products (0 initially)
        Product::all()->each(fn ($p) => 
            Stock::firstOrCreate(['product_id' => $p->id], ['qty_available' => 0, 'qty_reserved' => 0])
        );
    }

    private function createTransactions(User $admin): void
    {
        $products = Product::all();
        $suppliers = Supplier::all();
        $customers = Customer::all();

        // Create 5 StockIn (approved) with items
        for ($i = 1; $i <= 5; $i++) {
            $date = now()->subDays(rand(1, 60));
            $stockIn = StockIn::create([
                'code' => 'IN-' . $date->format('Ymd') . '-' . str_pad($i, 4, '0', STR_PAD_LEFT),
                'supplier_id' => $suppliers->random()->id,
                'date' => $date,
                'notes' => 'Pembelian rutin bulan ' . $date->format('F'),
                'status' => 'approved',
                'created_by' => $admin->id,
                'approved_by' => $admin->id,
                'approved_at' => $date->addHours(rand(1, 4)),
            ]);

            // Add 3-8 items
            $selectedProducts = $products->random(rand(3, 8));
            foreach ($selectedProducts as $product) {
                $qty = rand(10, 100);
                $unitPrice = $product->price * rand(80, 100) / 100; // slightly below retail
                
                StockInItem::create([
                    'stock_in_id' => $stockIn->id,
                    'product_id' => $product->id,
                    'qty' => $qty,
                    'unit_price' => round($unitPrice, 2),
                ]);

                // Update stock
                $stock = Stock::where('product_id', $product->id)->first();
                $stock->increment('qty_available', $qty);
            }
        }

        // Create 3 StockOut (approved) with items
        for ($i = 1; $i <= 3; $i++) {
            $date = now()->subDays(rand(1, 30));
            $stockOut = StockOut::create([
                'code' => 'OUT-' . $date->format('Ymd') . '-' . str_pad($i, 4, '0', STR_PAD_LEFT),
                'customer_id' => $customers->random()->id,
                'date' => $date,
                'notes' => 'Pengirjuan ke ' . $customers->random()->name,
                'status' => 'approved',
                'created_by' => $admin->id,
                'approved_by' => $admin->id,
                'approved_at' => $date->addHours(rand(1, 2)),
            ]);

            // Add 2-5 items (ensure stock available)
            $availableProducts = $products->filter(fn ($p) => $p->stock->qty_available > 0);
            $selectedProducts = $availableProducts->random(min(rand(2, 5), $availableProducts->count()));
            
            foreach ($selectedProducts as $product) {
                $maxQty = min($product->stock->qty_available, 50);
                if ($maxQty <= 0) continue;
                
                $qty = rand(1, $maxQty);
                $unitPrice = $product->price;
                
                StockOutItem::create([
                    'stock_out_id' => $stockOut->id,
                    'product_id' => $product->id,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                ]);

                // Update stock
                $stock = Stock::where('product_id', $product->id)->first();
                $stock->decrement('qty_available', $qty);
            }
        }

        // Create 2 draft StockIn
        for ($i = 1; $i <= 2; $i++) {
            $date = now()->subDays(rand(1, 7));
            $stockIn = StockIn::create([
                'code' => 'IN-' . $date->format('Ymd') . '-' . str_pad(10 + $i, 4, '0', STR_PAD_LEFT),
                'supplier_id' => $suppliers->random()->id,
                'date' => $date,
                'notes' => 'Draft pembelian menunggu approval',
                'status' => 'draft',
                'created_by' => $admin->id,
                'approved_by' => null,
                'approved_at' => null,
            ]);

            $selectedProducts = $products->random(rand(2, 4));
            foreach ($selectedProducts as $product) {
                StockInItem::create([
                    'stock_in_id' => $stockIn->id,
                    'product_id' => $product->id,
                    'qty' => rand(5, 50),
                    'unit_price' => round($product->price * 0.9, 2),
                ]);
            }
        }

        // Create 1 draft StockOut
        $date = now()->subDays(rand(1, 7));
        $stockOut = StockOut::create([
            'code' => 'OUT-' . $date->format('Ymd') . '-' . str_pad(10, 4, '0', STR_PAD_LEFT),
            'customer_id' => $customers->random()->id,
            'date' => $date,
            'notes' => 'Draft pengiriman menunggu approval',
            'status' => 'draft',
            'created_by' => $admin->id,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        $availableProducts = $products->filter(fn ($p) => $p->stock->qty_available > 0);
        $selectedProducts = $availableProducts->random(min(3, $availableProducts->count()));
        foreach ($selectedProducts as $product) {
            $maxQty = min($product->stock->qty_available, 30);
            if ($maxQty <= 0) continue;
            
            StockOutItem::create([
                'stock_out_id' => $stockOut->id,
                'product_id' => $product->id,
                'qty' => rand(1, $maxQty),
                'unit_price' => $product->price,
            ]);
        }
    }
}
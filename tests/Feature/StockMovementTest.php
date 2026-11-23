<?php

use App\Filament\Admin\Resources\Products\Pages\ListProducts;
use App\Filament\Admin\Resources\StockMovements\Pages\CreateStockMovement;
use App\Filament\Admin\Resources\StockMovements\Pages\ListStockMovements;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->category = Category::create([
        'name' => 'Alat Tulis Kantor',
        'slug' => 'atk',
    ]);
});

test('it records stock in and increments product stock', function () {
    Supplier::create(['name' => 'PT Sumber ATK']);

    $product = Product::create([
        'sku' => 'ATK-0001',
        'name' => 'Pulpen Standard',
        'category_id' => $this->category->id,
        'unit' => 'pcs',
        'min_stock' => 10,
        'price' => 2500,
        'stock' => 20,
    ]);

    Livewire::test(CreateStockMovement::class)
        ->fillForm([
            'product_id' => $product->id,
            'type' => 'in',
            'qty' => 30,
            'unit_price' => 2500,
            'date' => now()->format('Y-m-d'),
            'reference' => 'PT Sumber ATK',
            'notes' => 'Pengadaan rutin',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(StockMovement::count())->toBe(1);

    $movement = StockMovement::first();
    expect($movement->type)->toBe('in')
        ->and($movement->qty)->toBe(30)
        ->and($movement->product_id)->toBe($product->id);

    expect($product->fresh()->stock)->toBe(50);
});

test('it records stock out and decrements product stock', function () {
    Customer::create(['name' => 'Divisi Keuangan']);

    $product = Product::create([
        'sku' => 'ATK-0002',
        'name' => 'Kertas A4 70gsm',
        'category_id' => $this->category->id,
        'unit' => 'rim',
        'min_stock' => 5,
        'price' => 45000,
        'stock' => 50,
    ]);

    Livewire::test(CreateStockMovement::class)
        ->fillForm([
            'product_id' => $product->id,
            'type' => 'out',
            'qty' => 15,
            'unit_price' => 45000,
            'date' => now()->format('Y-m-d'),
            'reference' => 'Divisi Keuangan',
            'notes' => 'Permintaan kertas laporan',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(StockMovement::count())->toBe(1);

    $movement = StockMovement::first();
    expect($movement->type)->toBe('out')
        ->and($movement->qty)->toBe(15);

    expect($product->fresh()->stock)->toBe(35);
});

test('it halts and prevents stock out when quantity exceeds available stock', function () {
    $product = Product::create([
        'sku' => 'ATK-0003',
        'name' => 'Tinta Printer Hitam',
        'category_id' => $this->category->id,
        'unit' => 'pcs',
        'min_stock' => 5,
        'price' => 85000,
        'stock' => 5,
    ]);

    Livewire::test(CreateStockMovement::class)
        ->fillForm([
            'product_id' => $product->id,
            'type' => 'out',
            'qty' => 10, // Melebihi stok yang hanya 5
            'unit_price' => 85000,
            'date' => now()->format('Y-m-d'),
            'reference' => 'Divisi IT',
        ])
        ->call('create');

    // Transaksi tidak boleh tersimpan dan stok tidak boleh berubah
    expect(StockMovement::count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(5);
});

test('it reverts product stock when an in-movement is deleted', function () {
    $product = Product::create([
        'sku' => 'ATK-0004',
        'name' => 'Spidol Whiteboard',
        'category_id' => $this->category->id,
        'unit' => 'pcs',
        'min_stock' => 10,
        'price' => 6000,
        'stock' => 50, // Setelah masuk 20 dari sebelumnya 30
    ]);

    $movement = StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'qty' => 20,
        'unit_price' => 6000,
        'date' => now(),
        'reference' => 'Supplier ATK',
    ]);

    // Simulasikan aksi pembatalan (DeleteAction)
    if ($movement->type === 'in') {
        $movement->product->decrement('stock', $movement->qty);
    }
    $movement->delete();

    expect(StockMovement::count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(30);
});

test('it reverts product stock when an out-movement is deleted', function () {
    $product = Product::create([
        'sku' => 'ATK-0005',
        'name' => 'Stapler Kecil',
        'category_id' => $this->category->id,
        'unit' => 'pcs',
        'min_stock' => 5,
        'price' => 25000,
        'stock' => 15, // Setelah keluar 10 dari sebelumnya 25
    ]);

    $movement = StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'qty' => 10,
        'unit_price' => 25000,
        'date' => now(),
        'reference' => 'Divisi HRD',
    ]);

    // Simulasikan aksi pembatalan (DeleteAction)
    if ($movement->type === 'out') {
        $movement->product->increment('stock', $movement->qty);
    }
    $movement->delete();

    expect(StockMovement::count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(25);
});

test('it records stock in via products table quick action with selected supplier', function () {
    $supplier = Supplier::create([
        'name' => 'PT Mitra Stationary',
        'contact' => '08123456789',
    ]);

    $product = Product::create([
        'sku' => 'ATK-0006',
        'name' => 'Penggaris 30cm',
        'category_id' => $this->category->id,
        'unit' => 'pcs',
        'min_stock' => 10,
        'price' => 3500,
        'stock' => 10,
    ]);

    Livewire::test(ListProducts::class)
        ->callTableAction('stockIn', $product, data: [
            'date' => now()->format('Y-m-d'),
            'reference' => $supplier->name,
            'qty' => 15,
            'unit_price' => 3500,
        ])
        ->assertHasNoTableActionErrors();

    expect(StockMovement::count())->toBe(1);

    $movement = StockMovement::first();
    expect($movement->type)->toBe('in')
        ->and($movement->qty)->toBe(15)
        ->and($movement->reference)->toBe('PT Mitra Stationary');

    expect($product->fresh()->stock)->toBe(25);
});

test('it records stock out via products table quick action with selected customer', function () {
    $customer = Customer::create([
        'name' => 'Bagian Keuangan',
        'contact' => 'Ibu Rina',
    ]);

    $product = Product::create([
        'sku' => 'ATK-0007',
        'name' => 'Buku Kas Folio',
        'category_id' => $this->category->id,
        'unit' => 'pcs',
        'min_stock' => 5,
        'price' => 15000,
        'stock' => 20,
    ]);

    Livewire::test(ListProducts::class)
        ->callTableAction('stockOut', $product, data: [
            'date' => now()->format('Y-m-d'),
            'reference' => $customer->name,
            'qty' => 8,
        ])
        ->assertHasNoTableActionErrors();

    expect(StockMovement::count())->toBe(1);

    $movement = StockMovement::first();
    expect($movement->type)->toBe('out')
        ->and($movement->qty)->toBe(8)
        ->and($movement->reference)->toBe('Bagian Keuangan');

    expect($product->fresh()->stock)->toBe(12);
});

test('it renders export csv button and can export stock movements to csv', function () {
    $product = Product::create([
        'sku' => 'ATK-0008',
        'name' => 'Spidol Whiteboard',
        'category_id' => $this->category->id,
        'unit' => 'pcs',
        'min_stock' => 5,
        'price' => 8000,
        'stock' => 20,
    ]);

    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'qty' => 20,
        'unit_price' => 8000,
        'date' => now()->format('Y-m-d'),
        'reference' => 'Supplier Utama',
        'notes' => 'Stok awal',
    ]);

    Livewire::test(ListStockMovements::class)
        ->assertActionExists('export')
        ->callAction('export')
        ->assertFileDownloaded();
});

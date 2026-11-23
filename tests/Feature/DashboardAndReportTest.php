<?php

use App\Filament\Admin\Pages\StockReport;
use App\Filament\Admin\Resources\Products\Pages\ListProducts;
use App\Filament\Admin\Resources\Products\Pages\ViewProduct;
use App\Filament\Admin\Resources\Products\RelationManagers\StockMovementsRelationManager;
use App\Filament\Admin\Widgets\LowStockWidget;
use App\Filament\Admin\Widgets\RecentActivityWidget;
use App\Filament\Admin\Widgets\StockSummaryWidget;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->user = User::factory()->create();
    $this->category = Category::create([
        'name' => 'Alat Tulis Kantor',
        'slug' => 'atk',
    ]);
});

test('it redirects unauthenticated user away from admin dashboard', function () {
    $response = $this->get('/admin');

    $response->assertRedirect('/admin/login');
});

test('it allows authenticated user to access dashboard page', function () {
    $this->actingAs($this->user);

    $response = $this->get('/admin');

    $response->assertOk();
    $response->assertSee('Dashboard');
});

test('it renders dashboard widgets successfully', function () {
    $this->actingAs($this->user);

    Product::create([
        'sku' => 'ATK-0001',
        'name' => 'Pulpen Standard',
        'category_id' => $this->category->id,
        'unit' => 'pcs',
        'min_stock' => 10,
        'price' => 2500,
        'stock' => 5, // Low stock
    ]);

    Livewire::test(StockSummaryWidget::class)
        ->assertSuccessful()
        ->assertSee('Total Produk')
        ->assertSee('Low Stock');

    Livewire::test(LowStockWidget::class)
        ->assertSuccessful()
        ->assertSee('Pulpen Standard');

    Livewire::test(RecentActivityWidget::class)
        ->assertSuccessful();
});

test('it allows authenticated user to access stock report page', function () {
    $this->actingAs($this->user);

    Product::create([
        'sku' => 'ATK-0002',
        'name' => 'Kertas A4 70gsm',
        'category_id' => $this->category->id,
        'unit' => 'rim',
        'min_stock' => 15,
        'price' => 45000,
        'stock' => 30,
    ]);

    $response = $this->get('/admin/stock-report');

    $response->assertOk();
    $response->assertSee('Kertas A4 70gsm');
    $response->assertSee('Total Nilai Aset');
});

test('it can export stock report data to csv', function () {
    $this->actingAs($this->user);

    Product::create([
        'sku' => 'ATK-0003',
        'name' => 'Stabilo Kuning',
        'category_id' => $this->category->id,
        'unit' => 'pcs',
        'min_stock' => 10,
        'price' => 3500,
        'stock' => 25,
    ]);

    Livewire::test(StockReport::class)
        ->callTableAction('export')
        ->assertFileDownloaded();
});

test('it renders exactly 2 main navigation items in admin sidebar', function () {
    $this->actingAs($this->user);

    $panel = Filament::getPanel('admin');
    $navigation = $panel->getNavigation();

    $rootItems = [];
    foreach ($navigation as $group) {
        foreach ($group->getItems() as $item) {
            $rootItems[] = $item->getLabel();
        }
    }

    expect($rootItems)->toBe(['Dashboard', 'Manajemen Stok']);
});

test('it redirects stock inventory cluster to products tab', function () {
    $this->actingAs($this->user);

    $response = $this->get('/admin/stock-inventory');

    $response->assertRedirect('/admin/stock-inventory/products');
});

test('it allows authenticated user to access clustered products and stock movements', function () {
    $this->actingAs($this->user);

    $productResponse = $this->get('/admin/stock-inventory/products');
    $productResponse->assertOk();
    $productResponse->assertSee('Data Barang & Stok');
    $productResponse->assertSee('Riwayat Keluar - Masuk');

    $movementResponse = $this->get('/admin/stock-inventory/stock-movements');
    $movementResponse->assertOk();
    $movementResponse->assertSee('Data Barang & Stok');
    $movementResponse->assertSee('Riwayat Keluar - Masuk');
});

test('it can export products catalog to csv from list products page', function () {
    $this->actingAs($this->user);

    Product::create([
        'sku' => 'ATK-0099',
        'name' => 'Klip Kertas Warna',
        'category_id' => $this->category->id,
        'unit' => 'box',
        'min_stock' => 5,
        'price' => 5000,
        'stock' => 15,
    ]);

    Livewire::test(ListProducts::class)
        ->assertActionExists('export')
        ->callAction('export')
        ->assertFileDownloaded();
});

test('it renders product detail view page with custom infolist and relations', function () {
    $this->actingAs($this->user);

    $product = Product::create([
        'sku' => 'ATK-0100',
        'name' => 'Kopi Kapal Api',
        'category_id' => $this->category->id,
        'unit' => 'pcs',
        'min_stock' => 10,
        'price' => 1500,
        'stock' => 1,
    ]);

    $response = $this->get("/admin/stock-inventory/products/{$product->id}");
    $response->assertOk();
    $response->assertSee('Kopi Kapal Api');
    $response->assertSee('ATK-0100');
    $response->assertSee('Stok Saat Ini');
    $response->assertSee('Status Ketersediaan');
    $response->assertSee('Total Nilai Aset Stok');
    $response->assertSee('StockMovementsRelationManager');

    Livewire::test(StockMovementsRelationManager::class, [
        'ownerRecord' => $product,
        'pageClass' => ViewProduct::class,
    ])
        ->assertSuccessful()
        ->assertSee('Riwayat Keluar - Masuk Produk Ini');
});

test('it generates unique sku even when previous products with same prefix are soft deleted', function () {
    $cat = Category::create([
        'name' => 'Elektronik',
        'slug' => 'elektronik',
    ]);

    $p1 = Product::create([
        'name' => 'Mouse USB',
        'category_id' => $cat->id,
        'unit' => 'pcs',
        'price' => 50000,
    ]);

    expect($p1->sku)->toBe('ELE-0001');

    $p1->delete();

    $p2 = Product::create([
        'name' => 'Keyboard USB',
        'category_id' => $cat->id,
        'unit' => 'pcs',
        'price' => 100000,
    ]);

    expect($p2->sku)->toBe('ELE-0002');
});

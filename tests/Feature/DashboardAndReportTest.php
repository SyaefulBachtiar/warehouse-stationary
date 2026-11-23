<?php

use App\Filament\Admin\Pages\StockReport;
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

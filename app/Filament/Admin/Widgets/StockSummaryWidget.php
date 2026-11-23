<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Pages\Dashboard\DashboardFilterService;
use App\Filament\Admin\Resources\Products\ProductResource;
use App\Filament\Admin\Resources\StockMovements\StockMovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class StockSummaryWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    #[On('dashboard-filters-updated')]
    public function refreshWidget(): void
    {
        // Widget akan refresh otomatis saat filter dashboard diubah
    }

    protected function getStats(): array
    {
        $filters = DashboardFilterService::getFilters();

        $totalProducts = Product::count();

        $totalStockValue = Product::query()
            ->selectRaw('SUM(stock * price) as total')
            ->value('total') ?? 0;

        $lowStockCount = Product::query()
            ->whereColumn('stock', '<=', 'min_stock')
            ->where('stock', '>', 0)
            ->count();

        $outOfStockCount = Product::query()
            ->where('stock', '<=', 0)
            ->count();

        $stockInQuery = StockMovement::query()->in();
        DashboardFilterService::applyDateFilter($stockInQuery, 'date');
        $totalStockInQty = (int) $stockInQuery->sum('qty');

        $stockInValueQuery = StockMovement::query()->in();
        DashboardFilterService::applyDateFilter($stockInValueQuery, 'date');
        $totalStockInValue = $stockInValueQuery
            ->selectRaw('SUM(qty * unit_price) as total')
            ->value('total') ?? 0;

        $stockOutQuery = StockMovement::query()->out();
        DashboardFilterService::applyDateFilter($stockOutQuery, 'date');
        $totalStockOutQty = (int) $stockOutQuery->sum('qty');

        $stockOutValueQuery = StockMovement::query()->out();
        DashboardFilterService::applyDateFilter($stockOutValueQuery, 'date');
        $totalStockOutValue = $stockOutValueQuery
            ->selectRaw('SUM(qty * unit_price) as total')
            ->value('total') ?? 0;

        $periodDesc = $this->getPeriodDescription($filters);

        return [
            Stat::make('Total Produk', number_format($totalProducts, 0, ',', '.'))
                ->description('Barang aktif di gudang')
                ->descriptionIcon('heroicon-m-cube')
                ->color('primary')
                ->url(ProductResource::getUrl('index')),

            Stat::make('Total Nilai Stok', 'Rp '.number_format($totalStockValue, 0, ',', '.'))
                ->description('Estimasi nilai aset saat ini')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->url(ProductResource::getUrl('index')),

            Stat::make('Low Stock', number_format($lowStockCount, 0, ',', '.'))
                ->description($lowStockCount > 0 ? 'Stok menipis, segera restock' : 'Tidak ada stok menipis')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($lowStockCount > 0 ? 'warning' : 'gray')
                ->url(ProductResource::getUrl('index', ['tableFilters' => ['stock_status' => ['value' => 'low']]])),

            Stat::make('Out of Stock', number_format($outOfStockCount, 0, ',', '.'))
                ->description($outOfStockCount > 0 ? 'Stok kosong (= 0)' : 'Tidak ada stok kosong')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color($outOfStockCount > 0 ? 'danger' : 'gray')
                ->url(ProductResource::getUrl('index', ['tableFilters' => ['stock_status' => ['value' => 'out']]])),

            Stat::make("Barang Masuk ({$periodDesc})", '+'.number_format($totalStockInQty, 0, ',', '.'))
                ->description('Nilai: Rp '.number_format($totalStockInValue, 0, ',', '.'))
                ->descriptionIcon('heroicon-m-arrow-down-tray')
                ->color('info')
                ->url(StockMovementResource::getUrl('index', ['tableFilters' => ['type' => ['value' => 'in']]])),

            Stat::make("Barang Keluar ({$periodDesc})", '-'.number_format($totalStockOutQty, 0, ',', '.'))
                ->description('Nilai: Rp '.number_format($totalStockOutValue, 0, ',', '.'))
                ->descriptionIcon('heroicon-m-arrow-up-tray')
                ->color('gray')
                ->url(StockMovementResource::getUrl('index', ['tableFilters' => ['type' => ['value' => 'out']]])),
        ];
    }

    private function getPeriodDescription(array $filters): string
    {
        if ($filters['start_date'] && $filters['end_date']) {
            return $filters['start_date']->format('d/m').'–'.$filters['end_date']->format('d/m/Y');
        }

        if ($filters['start_date']) {
            return 'sejak '.$filters['start_date']->format('d/m/Y');
        }

        if ($filters['end_date']) {
            return 's/d '.$filters['end_date']->format('d/m/Y');
        }

        return 'Bulan Ini';
    }
}

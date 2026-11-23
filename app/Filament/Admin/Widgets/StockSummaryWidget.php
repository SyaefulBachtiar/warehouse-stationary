<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Pages\Dashboard\DashboardFilterService;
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

        // Barang Masuk (filtered by date)
        $stockInQuery = StockMovement::query()->in();
        DashboardFilterService::applyDateFilter($stockInQuery, 'date');
        $totalStockInQty = $stockInQuery->sum('qty');
        $totalStockInValue = StockMovement::query()->in();
        DashboardFilterService::applyDateFilter($totalStockInValue, 'date');
        $totalStockInValue = $totalStockInValue
            ->selectRaw('SUM(qty * unit_price) as total')
            ->value('total') ?? 0;

        // Barang Keluar (filtered by date)
        $stockOutQuery = StockMovement::query()->out();
        DashboardFilterService::applyDateFilter($stockOutQuery, 'date');
        $totalStockOutQty = $stockOutQuery->sum('qty');
        $totalStockOutValue = StockMovement::query()->out();
        DashboardFilterService::applyDateFilter($totalStockOutValue, 'date');
        $totalStockOutValue = $totalStockOutValue
            ->selectRaw('SUM(qty * unit_price) as total')
            ->value('total') ?? 0;

        $periodDesc = $this->getPeriodDescription($filters);

        return [
            Stat::make('Total Produk', $totalProducts)
                ->description('Semua produk terdaftar')
                ->descriptionIcon('heroicon-m-cube')
                ->color('primary')
                ->chart([7, 3, 4, 5, 6, 3, 5])
                ->url(route('filament.admin.resources.products.index')),

            Stat::make('Total Nilai Stok', 'Rp '.number_format($totalStockValue, 0, ',', '.'))
                ->description('Berdasarkan harga produk x stok')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success')
                ->chart([5, 4, 6, 3, 5, 7, 4])
                ->url(route('filament.admin.resources.products.index')),

            Stat::make('Low Stock', $lowStockCount)
                ->description('Produk <= min stok')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('warning')
                ->chart([3, 5, 2, 4, 3, 2, 1])
                ->url(route('filament.admin.resources.products.index', ['tableFilters' => ['stock_status' => ['value' => 'low']]])),

            Stat::make('Out of Stock', $outOfStockCount)
                ->description('Stok = 0')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger')
                ->chart([1, 0, 2, 1, 0, 1, 0])
                ->url(route('filament.admin.resources.products.index', ['tableFilters' => ['stock_status' => ['value' => 'out']]])),

            Stat::make("Barang Masuk {$periodDesc}", $totalStockInQty)
                ->description("Jumlah transaksi masuk {$periodDesc}")
                ->descriptionIcon('heroicon-m-arrow-down-tray')
                ->color('info')
                ->chart([2, 3, 1, 4, 2, 3, 2])
                ->url(route('filament.admin.resources.stock-movements.index', ['tableFilters' => ['type' => ['value' => 'in']]])),

            Stat::make("Barang Keluar {$periodDesc}", $totalStockOutQty)
                ->description("Jumlah transaksi keluar {$periodDesc}")
                ->descriptionIcon('heroicon-m-arrow-up-tray')
                ->color('gray')
                ->chart([3, 2, 4, 1, 3, 2, 1])
                ->url(route('filament.admin.resources.stock-movements.index', ['tableFilters' => ['type' => ['value' => 'out']]])),

            Stat::make("Nilai Masuk {$periodDesc}", 'Rp '.number_format($totalStockInValue, 0, ',', '.'))
                ->description("Total nilai barang masuk {$periodDesc}")
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success')
                ->chart([4, 2, 5, 3, 4, 6, 2])
                ->url(route('filament.admin.resources.stock-movements.index', ['tableFilters' => ['type' => ['value' => 'in']]])),

            Stat::make("Nilai Keluar {$periodDesc}", 'Rp '.number_format($totalStockOutValue, 0, ',', '.'))
                ->description("Total nilai barang keluar {$periodDesc}")
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('danger')
                ->chart([3, 4, 2, 5, 3, 4, 1])
                ->url(route('filament.admin.resources.stock-movements.index', ['tableFilters' => ['type' => ['value' => 'out']]])),
        ];
    }

    private function getPeriodDescription(array $filters): string
    {
        if ($filters['start_date'] && $filters['end_date']) {
            return $filters['start_date']->format('d/m/Y').' - '.$filters['end_date']->format('d/m/Y');
        } elseif ($filters['start_date']) {
            return 'dari '.$filters['start_date']->format('d/m/Y');
        } elseif ($filters['end_date']) {
            return 'sampai '.$filters['end_date']->format('d/m/Y');
        }

        return 'Bulan Ini';
    }
}

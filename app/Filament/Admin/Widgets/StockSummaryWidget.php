<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Product;
use App\Models\Stock;
use App\Models\StockIn;
use App\Models\StockOut;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StockSummaryWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $totalProducts = Product::count();
        $totalStockValue = Stock::query()
            ->join('products', 'stocks.product_id', '=', 'products.id')
            ->selectRaw('SUM(stocks.qty_available * products.price) as total')
            ->value('total') ?? 0;

        $lowStockCount = Product::query()
            ->whereHas('stock', fn ($q) => $q->whereRaw('qty_available <= min_stock'))
            ->count();

        $totalStockInThisMonth = StockIn::query()
            ->where('status', 'approved')
            ->whereMonth('approved_at', now()->month)
            ->whereYear('approved_at', now()->year)
            ->count();

        $totalStockOutThisMonth = StockOut::query()
            ->where('status', 'approved')
            ->whereMonth('approved_at', now()->month)
            ->whereYear('approved_at', now()->year)
            ->count();

        $outOfStockCount = Product::query()
            ->whereHas('stock', fn ($q) => $q->where('qty_available', 0))
            ->count();

        return [
            Stat::make('Total Produk', $totalProducts)
                ->description('Semua produk terdaftar')
                ->descriptionIcon('heroicon-m-cube')
                ->color('primary')
                ->chart([7, 3, 4, 5, 6, 3, 5]),

            Stat::make('Total Nilai Stok', 'Rp ' . number_format($totalStockValue, 0, ',', '.'))
                ->description('Berdasarkan harga produk × stok')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success')
                ->chart([5, 4, 6, 3, 5, 7, 4]),

            Stat::make('Low Stock', $lowStockCount)
                ->description('Produk ≤ min stok')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('warning')
                ->chart([3, 5, 2, 4, 3, 2, 1]),

            Stat::make('Out of Stock', $outOfStockCount)
                ->description('Stok = 0')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger')
                ->chart([1, 0, 2, 1, 0, 1, 0]),

            Stat::make('Barang Masuk (Bulan Ini)', $totalStockInThisMonth)
                ->description('Transaksi approved')
                ->descriptionIcon('heroicon-m-arrow-down-tray')
                ->color('info')
                ->chart([2, 3, 1, 4, 2, 3, 2]),

            Stat::make('Barang Keluar (Bulan Ini)', $totalStockOutThisMonth)
                ->description('Transaksi approved')
                ->descriptionIcon('heroicon-m-arrow-up-tray')
                ->color('gray')
                ->chart([3, 2, 4, 1, 3, 2, 1]),
        ];
    }
}
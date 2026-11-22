<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Pages\Dashboard\DashboardFilterService;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockIn;
use App\Models\StockOut;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class StockSummaryWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = "full";

    #[On("dashboard-filters-updated")]
    public function refreshWidget(): void
    {
        // $this->reset();
    }

    protected function getStats(): array
    {
        $filters = DashboardFilterService::getFilters();

        $totalProducts = Product::count();
        $totalStockValue = Stock::query()
            ->join("products", "stocks.product_id", "=", "products.id")
            ->selectRaw("SUM(stocks.qty_available * products.price) as total")
            ->value("total") ?? 0;

        $lowStockCount = Product::query()
            ->whereHas("stock", fn ($q) => $q->whereRaw("qty_available <= min_stock"))
            ->count();

        $stockInQuery = StockIn::query();
        DashboardFilterService::applyDateFilter($stockInQuery, "date");
        $totalStockIn = $stockInQuery->count();

        $stockOutQuery = StockOut::query();
        DashboardFilterService::applyDateFilter($stockOutQuery, "date");
        $totalStockOut = $stockOutQuery->count();

        $outOfStockCount = Product::query()
            ->whereHas("stock", fn ($q) => $q->where("qty_available", 0))
            ->count();

        // Filtered stats
                $stockInValueQuery = StockIn::query()
                    ->join('stock_in_items', 'stock_ins.id', '=', 'stock_in_items.stock_in_id')
                    ->join('products', 'stock_in_items.product_id', '=', 'products.id');
                DashboardFilterService::applyDateFilter($stockInValueQuery, 'stock_ins.date');
                $totalStockInValue = $stockInValueQuery
                    ->selectRaw('SUM(stock_in_items.qty * products.price) as total')
                    ->value('total') ?? 0;

                $stockOutValueQuery = StockOut::query()
                    ->join('stock_out_items', 'stock_outs.id', '=', 'stock_out_items.stock_out_id')
                    ->join('products', 'stock_out_items.product_id', '=', 'products.id');
                DashboardFilterService::applyDateFilter($stockOutValueQuery, 'stock_outs.date');
                $totalStockOutValue = $stockOutValueQuery
                    ->selectRaw('SUM(stock_out_items.qty * products.price) as total')
                    ->value('total') ?? 0;

        $periodDesc = $this->getPeriodDescription($filters);

        return [
            Stat::make("Total Produk", $totalProducts)
                ->description("Semua produk terdaftar")
                ->descriptionIcon("heroicon-m-cube")
                ->color("primary")
                ->chart([7, 3, 4, 5, 6, 3, 5])
                ->url(route("filament.admin.resources.products.index")),

            Stat::make("Total Nilai Stok", "Rp " . number_format($totalStockValue, 0, ",", "."))
                ->description("Berdasarkan harga produk x stok")
                ->descriptionIcon("heroicon-m-currency-dollar")
                ->color("success")
                ->chart([5, 4, 6, 3, 5, 7, 4])
                ->url(route("filament.admin.resources.products.index")),

            Stat::make("Low Stock", $lowStockCount)
                ->description("Produk <= min stok")
                ->descriptionIcon("heroicon-m-exclamation-triangle")
                ->color("warning")
                ->chart([3, 5, 2, 4, 3, 2, 1])
                ->url(route("filament.admin.resources.products.index", ["filters" => ["is_low_stock" => ["value" => "1"]]])),

            Stat::make("Out of Stock", $outOfStockCount)
                ->description("Stok = 0")
                ->descriptionIcon("heroicon-m-x-circle")
                ->color("danger")
                ->chart([1, 0, 2, 1, 0, 1, 0])
                ->url(route("filament.admin.resources.products.index", ["filters" => ["is_low_stock" => ["value" => "1"]]])),

            Stat::make("Barang Masuk {$periodDesc}", $totalStockIn)
                ->description("Transaksi {$periodDesc}")
                ->descriptionIcon("heroicon-m-arrow-down-tray")
                ->color("info")
                ->chart([2, 3, 1, 4, 2, 3, 2])
                ->url(route("filament.admin.resources.stock-ins.index")),

            Stat::make("Barang Keluar {$periodDesc}", $totalStockOut)
                ->description("Transaksi {$periodDesc}")
                ->descriptionIcon("heroicon-m-arrow-up-tray")
                ->color("gray")
                ->chart([3, 2, 4, 1, 3, 2, 1])
                ->url(route("filament.admin.resources.stock-outs.index")),

            Stat::make("Nilai Masuk {$periodDesc}", "Rp " . number_format($totalStockInValue, 0, ",", "."))
                ->description("Total nilai {$periodDesc}")
                ->descriptionIcon("heroicon-m-currency-dollar")
                ->color("success")
                ->chart([4, 2, 5, 3, 4, 6, 2])
                ->url(route("filament.admin.resources.stock-ins.index")),

            Stat::make("Nilai Keluar {$periodDesc}", "Rp " . number_format($totalStockOutValue, 0, ",", "."))
                ->description("Total nilai {$periodDesc}")
                ->descriptionIcon("heroicon-m-currency-dollar")
                ->color("danger")
                ->chart([3, 4, 2, 5, 3, 4, 1])
                ->url(route("filament.admin.resources.stock-outs.index")),
        ];
    }

    private function getPeriodDescription(array $filters): string
    {
        if ($filters["start_date"] && $filters["end_date"]) {
            return $filters["start_date"]->format("d/m/Y") . " - " . $filters["end_date"]->format("d/m/Y");
        } elseif ($filters["start_date"]) {
            return "dari " . $filters["start_date"]->format("d/m/Y");
        } elseif ($filters["end_date"]) {
            return "sampai " . $filters["end_date"]->format("d/m/Y");
        }

        return "Bulan Ini";
    }
}
<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Pages\Dashboard\DashboardFilterService;
use App\Models\Product;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Livewire\Attributes\On;

class LowStockWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    #[On('dashboard-filters-updated')]
    public function refreshWidget(): void
    {
        $this->resetPage();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
                    ->join('stocks', 'products.id', '=', 'stocks.product_id')
                    ->whereRaw('stocks.qty_available <= products.min_stock')
                    ->select('products.*', 'stocks.qty_available')
                    ->orderByRaw('(stocks.qty_available / NULLIF(products.min_stock, 0)) ASC')
            )
            ->columns([
                Tables\Columns\TextColumn::make('sku')
                    ->label('Kode Barang')
                    ->searchable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Produk')
                    ->searchable()
                    ->limit(40),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge(),

                Tables\Columns\TextColumn::make('qty_available')
                    ->label('Stok Tersedia')
                    ->numeric()
                    ->color('danger')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('min_stock')
                    ->label('Min Stok')
                    ->numeric(),

                Tables\Columns\TextColumn::make('unit.name')
                    ->label('Satuan'),
            ])
            ->defaultSort('qty_available', 'asc')
            ->paginated(false);
    }
}
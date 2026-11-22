<?php

namespace App\Filament\Admin\Pages;

use App\Models\Product;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables;
use Filament\Actions\Action;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use BackedEnum;
use UnitEnum;

class StockReport extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.admin.pages.stock-report';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
                    ->join('stocks', 'products.id', '=', 'stocks.product_id')
                    ->select('products.*', 'stocks.qty_available as stock_qty_available')
                    ->selectRaw('(stocks.qty_available * products.price) as stock_value')
                    ->with(['category', 'unit'])
            )
            ->columns([
                TextColumn::make('sku')
                    ->label('Kode Barang')
                    ->searchable()
                    ->sortable(),

                ImageColumn::make('image')
                    ->label('Gambar')
                    ->circular()
                    ->size(40),

                TextColumn::make('name')
                    ->label('Produk')
                    ->searchable()
                    ->sortable()
                    ->limit(50),

                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge(),

                TextColumn::make('unit.name')
                    ->label('Satuan'),

                TextColumn::make('stock_qty_available')
                    ->label('Stok Tersedia')
                    ->numeric()
                    ->sortable()
                    ->color(fn ($state, $record) => $record && $state < ($record->min_stock ?? 0) ? 'danger' : ($state === 0 ? 'danger' : 'success'))
                    ->weight(fn ($state, $record) => $record && $state < ($record->min_stock ?? 0) ? 'bold' : 'normal'),

                TextColumn::make('min_stock')
                    ->label('Min Stok')
                    ->numeric()
                    ->sortable(),

                BadgeColumn::make('stock_status')
                    ->label('Status Stok')
                    ->getStateUsing(fn ($record) => match (true) {
                        !$record->stock_qty_available || $record->stock_qty_available === 0 => 'out',
                        $record->stock_qty_available <= $record->min_stock => 'low',
                        default => 'ok',
                    })
                    ->colors([
                        'danger' => 'out',
                        'warning' => 'low',
                        'success' => 'ok',
                    ])
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'out' => 'Out of Stock',
                        'low' => 'Low Stock',
                        'ok' => 'Normal',
                    }),

                TextColumn::make('price')
                    ->label('Harga Beli')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('stock_value')
                    ->label('Nilai Stok')
                    ->money('IDR')
                    ->getStateUsing(fn ($record) => ($record->stock_qty_available ?? 0) * ($record->price ?? 0))
                    ->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('unit_id')
                    ->label('Satuan')
                    ->relationship('unit', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('stock_status')
                    ->label('Status Stok')
                    ->options([
                        'ok' => 'Normal',
                        'low' => 'Low Stock',
                        'out' => 'Out of Stock',
                    ])
                    ->query(fn ($query, $value) => match ($value) {
                        'low' => $query->whereRaw('stock_qty_available > 0 AND stock_qty_available <= min_stock'),
                        'out' => $query->where('stock_qty_available', 0),
                        'ok' => $query->whereRaw('stock_qty_available > min_stock'),
                        default => $query,
                    }),
            ])
            ->headerActions([
                Action::make('export')
                    ->label('Export Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(fn () => $this->exportReport()),
            ])
            ->defaultSort('stock_qty_available', 'asc')
            ->paginated([10, 25, 50, 100]);
    }

    public function exportReport(): void
    {
        // TODO: Implement Excel export
        \Filament\Notifications\Notification::make()
            ->title('Export feature coming soon')
            ->warning()
            ->send();
    }
}
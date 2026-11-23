<?php

namespace App\Filament\Admin\Pages;

use App\Models\Product;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class StockReport extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.admin.pages.stock-report';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
                    ->with(['category'])
                    ->selectRaw('*, (stock * price) as total_value')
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

                TextColumn::make('unit')
                    ->label('Satuan'),

                TextColumn::make('stock')
                    ->label('Stok Saat Ini')
                    ->numeric()
                    ->sortable()
                    ->color(fn ($state, $record) => $state <= 0 ? 'danger' : ($state <= ($record->min_stock ?? 0) ? 'warning' : 'success'))
                    ->weight(fn ($state, $record) => $state <= ($record->min_stock ?? 0) ? 'bold' : 'normal'),

                TextColumn::make('min_stock')
                    ->label('Batas Minimum')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('stock_status')
                    ->label('Status Stok')
                    ->badge()
                    ->getStateUsing(fn (Product $record): string => match (true) {
                        $record->stock <= 0 => 'Out of Stock',
                        $record->stock <= $record->min_stock => 'Low Stock',
                        default => 'Normal',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Out of Stock' => 'danger',
                        'Low Stock' => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('price')
                    ->label('Harga Beli')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('total_value')
                    ->label('Total Nilai Aset')
                    ->money('IDR')
                    ->sortable(query: fn ($query, $direction) => $query->orderByRaw("(stock * price) {$direction}")),
            ])
            ->filters([
                TrashedFilter::make(),

                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('stock_status')
                    ->label('Status Stok')
                    ->options([
                        'normal' => 'Normal',
                        'low' => 'Low Stock',
                        'out' => 'Out of Stock',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if ($value === null || $value === '') {
                            return $query;
                        }

                        return match ($value) {
                            'normal' => $query->whereColumn('stock', '>', 'min_stock'),
                            'low' => $query->where('stock', '>', 0)
                                ->whereColumn('stock', '<=', 'min_stock'),
                            'out' => $query->where('stock', '<=', 0),
                            default => $query,
                        };
                    }),
            ])
            ->headerActions([
                Action::make('export')
                    ->label('Export CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(fn (): StreamedResponse => $this->exportReport()),
            ])
            ->defaultSort('stock', 'asc')
            ->paginated([10, 25, 50, 100]);
    }

    public function exportReport(): StreamedResponse
    {
        $products = $this->getTableQueryForExport()->get();

        $filename = 'laporan-stok-'.now()->format('Y-m-d-H-i-s').'.csv';

        return response()->streamDownload(function () use ($products) {
            $file = fopen('php://output', 'w');

            // BOM UTF-8 untuk Excel
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header CSV
            fputcsv($file, [
                'Kode Barang',
                'Nama Produk',
                'Kategori',
                'Satuan',
                'Stok Saat Ini',
                'Batas Minimum',
                'Status Stok',
                'Harga Satuan',
                'Total Nilai Aset',
            ], escape: '\\');

            foreach ($products as $product) {
                $status = match (true) {
                    $product->stock <= 0 => 'Out of Stock',
                    $product->stock <= $product->min_stock => 'Low Stock',
                    default => 'Normal',
                };

                fputcsv($file, [
                    $product->sku,
                    $product->name,
                    $product->category?->name ?? '-',
                    $product->unit,
                    $product->stock,
                    $product->min_stock,
                    $status,
                    $product->price,
                    $product->stock * $product->price,
                ], escape: '\\');
            }

            fclose($file);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

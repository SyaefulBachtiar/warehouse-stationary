<?php

namespace App\Filament\Admin\Resources\Products\Pages;

use App\Filament\Admin\Resources\Products\ProductResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn (): StreamedResponse => $this->exportProducts()),

            CreateAction::make()
                ->label('Tambah Barang')
                ->icon('heroicon-o-plus'),
        ];
    }

    public function exportProducts(): StreamedResponse
    {
        $products = $this->getTableQueryForExport()
            ->with(['category'])
            ->get();

        $filename = 'laporan-stok-barang-'.now()->timezone('Asia/Jakarta')->format('Y-m-d-H-i-s').'.csv';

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

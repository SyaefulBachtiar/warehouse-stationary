<?php

namespace App\Filament\Admin\Resources\StockMovements\Pages;

use App\Filament\Admin\Resources\StockMovements\StockMovementResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListStockMovements extends ListRecords
{
    protected static string $resource = StockMovementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(fn (): StreamedResponse => $this->exportMovements()),

            CreateAction::make()
                ->label('Catat Mutasi Baru')
                ->icon('heroicon-o-plus'),
        ];
    }

    public function exportMovements(): StreamedResponse
    {
        $movements = $this->getTableQueryForExport()
            ->with(['product.category'])
            ->get();

        $filename = 'mutasi-stok-'.now()->timezone('Asia/Jakarta')->format('Y-m-d-H-i-s').'.csv';

        return response()->streamDownload(function () use ($movements) {
            $file = fopen('php://output', 'w');

            // BOM UTF-8 untuk kompatibilitas Microsoft Excel
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header CSV
            fputcsv($file, [
                'Tanggal',
                'Tipe',
                'Kode Barang',
                'Nama Produk',
                'Kategori',
                'Jumlah',
                'Satuan',
                'Referensi',
                'Harga Satuan',
                'Total Nilai',
                'Catatan',
                'Waktu Input',
            ], escape: '\\');

            foreach ($movements as $movement) {
                fputcsv($file, [
                    $movement->date?->format('d/m/Y') ?? '-',
                    $movement->type === 'in' ? 'Masuk' : 'Keluar',
                    $movement->product?->sku ?? '-',
                    $movement->product?->name ?? '-',
                    $movement->product?->category?->name ?? '-',
                    $movement->qty,
                    $movement->product?->unit ?? '-',
                    $movement->reference ?? '-',
                    $movement->unit_price,
                    $movement->qty * $movement->unit_price,
                    $movement->notes ?? '-',
                    $movement->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') ?? '-',
                ], escape: '\\');
            }

            fclose($file);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

<?php

namespace App\Filament\Admin\Resources\StockMovements\Pages;

use App\Filament\Admin\Resources\StockMovements\StockMovementResource;
use App\Models\StockMovement;
use Filament\Resources\Pages\ViewRecord;

class ViewStockMovement extends ViewRecord
{
    protected static string $resource = StockMovementResource::class;

    public function getTitle(): string
    {
        /** @var StockMovement $record */
        $record = $this->getRecord();
        $type = $record->type === 'in' ? 'Barang Masuk' : 'Barang Keluar';

        return "{$type}: ".($record->product?->name ?? 'Produk Dihapus');
    }

    public function getSubheading(): ?string
    {
        /** @var StockMovement $record */
        $record = $this->getRecord();
        $date = $record->date?->translatedFormat('d F Y') ?? '-';
        $ref = $record->reference ?: 'Tanpa referensi';

        return "Tanggal: {$date} • Referensi: {$ref}";
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}

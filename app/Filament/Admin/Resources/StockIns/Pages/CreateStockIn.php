<?php

namespace App\Filament\Admin\Resources\StockIns\Pages;

use App\Filament\Admin\Resources\StockIns\StockInResource;
use App\Models\StockIn;
use App\Models\StockInItem;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateStockIn extends CreateRecord
{
    protected static string $resource = StockInResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $items = $data['items'] ?? [];
        unset($data['items']);

        // Auto-generate code
        $date = now();
        $lastCode = StockIn::whereDate('created_at', $date)->max('code');
        $sequence = 1;
        if ($lastCode) {
            $parts = explode('-', $lastCode);
            $sequence = (int)end($parts) + 1;
        }
        $data['code'] = 'IN-' . $date->format('Ymd') . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);

        // Set created_by
        $data['created_by'] = auth()->id();
        $data['status'] = 'draft';

        return $data;
    }

    protected function afterCreate(): void
    {
        $items = $this->data['items'] ?? [];
        
        foreach ($items as $item) {
            StockInItem::create([
                'stock_in_id' => $this->record->id,
                'product_id' => $item['product_id'],
                'qty' => $item['qty'],
                'unit_price' => $item['unit_price'],
            ]);
        }

        Notification::make()
            ->title('Stock In created')
            ->body("Draft created with {$this->record->items->count()} items. Click 'Approve' to update stock.")
            ->success()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
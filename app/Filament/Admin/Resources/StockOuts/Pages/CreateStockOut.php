<?php

namespace App\Filament\Admin\Resources\StockOuts\Pages;

use App\Filament\Admin\Resources\StockOuts\StockOutResource;
use App\Models\StockOut;
use App\Models\StockOutItem;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateStockOut extends CreateRecord
{
    protected static string $resource = StockOutResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $items = $data['items'] ?? [];
        unset($data['items']);

        // Auto-generate code
        $date = now();
        $lastCode = StockOut::whereDate('created_at', $date)->max('code');
        $sequence = 1;
        if ($lastCode) {
            $parts = explode('-', $lastCode);
            $sequence = (int)end($parts) + 1;
        }
        $data['code'] = 'OUT-' . $date->format('Ymd') . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);

        // Set created_by
        $data['created_by'] = auth()->id();
        $data['status'] = 'draft';

        return $data;
    }

    protected function afterCreate(): void
    {
        $items = $this->data['items'] ?? [];
        
        foreach ($items as $item) {
            StockOutItem::create([
                'stock_out_id' => $this->record->id,
                'product_id' => $item['product_id'],
                'qty' => $item['qty'],
                'unit_price' => $item['unit_price'],
            ]);
        }

        Notification::make()
            ->title('Stock Out created')
            ->body("Draft created with {$this->record->items->count()} items. Click 'Approve' to update stock (will validate stock availability).")
            ->success()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
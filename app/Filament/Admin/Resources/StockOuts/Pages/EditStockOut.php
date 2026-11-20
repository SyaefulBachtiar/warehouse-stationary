<?php

namespace App\Filament\Admin\Resources\StockOuts\Pages;

use App\Filament\Admin\Resources\StockOuts\StockOutResource;
use App\Models\StockOutItem;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditStockOut extends EditRecord
{
    protected static string $resource = StockOutResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->visible(fn () => $this->record->isDraft()),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['items'] = $this->record->items->map(fn ($item) => [
            'product_id' => $item->product_id,
            'qty' => $item->qty,
            'unit_price' => $item->unit_price,
        ])->toArray();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $items = $data['items'] ?? [];
        unset($data['items']);

        // Only allow editing if draft
        if (!$this->record->isDraft()) {
            Notification::make()
                ->title('Cannot edit approved record')
                ->danger()
                ->send();
            $this->halt();
        }

        return $data;
    }

    protected function afterSave(): void
    {
        // Delete existing items
        $this->record->items()->delete();

        // Create new items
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
            ->title('Stock Out updated')
            ->success()
            ->send();
    }
}
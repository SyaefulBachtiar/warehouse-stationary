<?php

namespace App\Filament\Admin\Resources\StockMovements\Pages;

use App\Filament\Admin\Resources\StockMovements\StockMovementResource;
use App\Models\Product;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateStockMovement extends CreateRecord
{
    protected static string $resource = StockMovementResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $productId = $data['product_id'];
        $type = $data['type'];
        $qty = $data['qty'];

        if ($type === 'out') {
            $product = Product::find($productId);
            if ($product && $qty > $product->stock) {
                $productName = $product->name;
                $productStock = $product->stock;
                $productUnit = $product->unit;

                Notification::make()
                    ->title('Stok tidak mencukupi')
                    ->body("Stok {$productName} tersisa {$productStock} {$productUnit}, tidak bisa mengeluarkan {$qty} {$productUnit}.")
                    ->danger()
                    ->send();
                $this->halt();
            }
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $movement = $this->record;

        if ($movement->type === 'in') {
            $movement->product->increment('stock', $movement->qty);
        } elseif ($movement->type === 'out') {
            $movement->product->decrement('stock', $movement->qty);
        }

        $typeLabel = $movement->type === 'in' ? 'Stock In' : 'Stock Out';
        $currentStock = $movement->product->fresh()->stock;

        Notification::make()
            ->title('Mutasi berhasil dicatat')
            ->body("{$typeLabel} {$movement->qty} {$movement->product->unit} {$movement->product->name}. Stok sekarang: {$currentStock}")
            ->success()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

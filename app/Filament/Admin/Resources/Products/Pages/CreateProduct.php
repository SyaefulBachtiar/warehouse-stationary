<?php

namespace App\Filament\Admin\Resources\Products\Pages;

use App\Filament\Admin\Resources\Products\ProductResource;
use App\Models\Stock;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $stockData = $data['stock'] ?? [];
        unset($data['stock']);

        $product = static::getModel()::create($data);

        if (!empty($stockData)) {
            $product->stock()->create([
                'qty_available' => $stockData['qty_available'] ?? 0,
                'qty_reserved' => 0,
            ]);
        }

        return $product;
    }
}

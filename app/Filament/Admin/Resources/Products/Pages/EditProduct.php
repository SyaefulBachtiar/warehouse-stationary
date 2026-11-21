<?php

namespace App\Filament\Admin\Resources\Products\Pages;

use App\Filament\Admin\Resources\Products\ProductResource;
use App\Models\Stock;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['stock'] = [
            'qty_available' => $this->record->stock?->qty_available ?? 0,
            'qty_reserved' => $this->record->stock?->qty_reserved ?? 0,
        ];
        return $data;
    }

    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        $stockData = $data['stock'] ?? [];
        unset($data['stock']);

        $record->update($data);

        if (!empty($stockData)) {
            $record->stock()->updateOrCreate(
                ['product_id' => $record->id],
                [
                    'qty_available' => $stockData['qty_available'] ?? 0,
                    'qty_reserved' => 0,
                ]
            );
        }

        return $record;
    }
}

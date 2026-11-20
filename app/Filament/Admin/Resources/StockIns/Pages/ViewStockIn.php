<?php

namespace App\Filament\Admin\Resources\StockIns\Pages;

use App\Filament\Admin\Resources\StockIns\StockInResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewStockIn extends ViewRecord
{
    protected static string $resource = StockInResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->visible(fn () => $this->record->isDraft()),
        ];
    }
}
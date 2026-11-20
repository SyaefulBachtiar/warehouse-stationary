<?php

namespace App\Filament\Admin\Resources\StockOuts\Pages;

use App\Filament\Admin\Resources\StockOuts\StockOutResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewStockOut extends ViewRecord
{
    protected static string $resource = StockOutResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->visible(fn () => $this->record->isDraft()),
        ];
    }
}
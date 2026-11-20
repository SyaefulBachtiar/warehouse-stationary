<?php

namespace App\Filament\Admin\Resources\StockOuts\Pages;

use App\Filament\Admin\Resources\StockOuts\StockOutResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStockOuts extends ListRecords
{
    protected static string $resource = StockOutResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

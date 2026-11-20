<?php

namespace App\Filament\Admin\Resources\StockIns;

use App\Filament\Admin\Resources\StockIns\Pages\CreateStockIn;
use App\Filament\Admin\Resources\StockIns\Pages\EditStockIn;
use App\Filament\Admin\Resources\StockIns\Pages\ListStockIns;
use App\Filament\Admin\Resources\StockIns\Pages\ViewStockIn;
use App\Filament\Admin\Resources\StockIns\Schemas\StockInForm;
use App\Filament\Admin\Resources\StockIns\Schemas\StockInInfolist;
use App\Filament\Admin\Resources\StockIns\Tables\StockInsTable;
use App\Models\StockIn;
use App\Models\StockInItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class StockInResource extends Resource
{
    protected static ?string $model = StockIn::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static string|UnitEnum|null $navigationGroup = 'Transaksi';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return StockInForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return StockInInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StockInsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockIns::route('/'),
            'create' => CreateStockIn::route('/create'),
            'view' => ViewStockIn::route('/{record}'),
            'edit' => EditStockIn::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['supplier', 'creator', 'approver', 'items.product']);
    }
}
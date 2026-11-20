<?php

namespace App\Filament\Admin\Resources\StockOuts;

use App\Filament\Admin\Resources\StockOuts\Pages\CreateStockOut;
use App\Filament\Admin\Resources\StockOuts\Pages\EditStockOut;
use App\Filament\Admin\Resources\StockOuts\Pages\ListStockOuts;
use App\Filament\Admin\Resources\StockOuts\Pages\ViewStockOut;
use App\Filament\Admin\Resources\StockOuts\Schemas\StockOutForm;
use App\Filament\Admin\Resources\StockOuts\Schemas\StockOutInfolist;
use App\Filament\Admin\Resources\StockOuts\Tables\StockOutsTable;
use App\Models\StockOut;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class StockOutResource extends Resource
{
    protected static ?string $model = StockOut::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|UnitEnum|null $navigationGroup = 'Transaksi';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return StockOutForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return StockOutInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StockOutsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockOuts::route('/'),
            'create' => CreateStockOut::route('/create'),
            'view' => ViewStockOut::route('/{record}'),
            'edit' => EditStockOut::route('/{record}/edit'),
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
        return parent::getEloquentQuery()->with(['customer', 'creator', 'approver', 'items.product.stock']);
    }
}
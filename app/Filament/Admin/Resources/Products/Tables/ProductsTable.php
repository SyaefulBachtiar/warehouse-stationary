<?php

namespace App\Filament\Admin\Resources\Products\Tables;

use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                Product::query()->with(['category', 'unit', 'stock'])
            )
            ->columns([
                ImageColumn::make('image')
                    ->label('Gambar')
                    ->circular()
                    ->size(40),

                TextColumn::make('sku')
                    ->label('Kode Barang')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('unit.name')
                    ->label('Satuan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('min_stock')
                    ->label('Min Stok')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('price')
                    ->label('Harga Beli')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('stock.qty_available')
                    ->label('Stok Tersedia')
                    ->numeric()
                    ->default(0)
                    ->sortable()
                    ->color(fn ($state, ?Product $record) => $record && $state < ($record->min_stock ?? 0) ? 'danger' : 'success')
                    ->weight(fn ($state, ?Product $record) => $record && $state < ($record->min_stock ?? 0) ? 'bold' : 'normal'),

                BadgeColumn::make('is_low_stock')
                    ->label('Status Stok')
                    ->colors([
                        'danger' => true,
                        'success' => false,
                    ])
                    ->formatStateUsing(fn (bool $state) => $state ? 'Low Stock' : 'OK'),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),

                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('unit_id')
                    ->label('Satuan')
                    ->relationship('unit', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('is_low_stock')
                    ->label('Status Stok')
                    ->options([
                        '1' => 'Low Stock',
                        '0' => 'Normal',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        // "All": jangan filter apa pun
                        if ($value === null || $value === '') {
                            return $query;
                        }

                        return $query->whereHas('stock', fn (Builder $q) => $value === '1'
                            ? $q->whereColumn('stocks.qty_available', '<', 'products.min_stock')
                            : $q->whereColumn('stocks.qty_available', '>=', 'products.min_stock'));
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->paginated([10, 25, 50, 100, 'all']);
    }
}
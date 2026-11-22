<?php

namespace App\Filament\Admin\Resources\Products\Schemas;

use App\Models\Product;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Produk')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('sku')
                            ->label('Kode Barang'),
                        TextEntry::make('name')
                            ->label('Nama Produk'),
                        TextEntry::make('category.name')
                            ->label('Kategori'),
                        TextEntry::make('unit')
                            ->label('Satuan')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'pcs' => 'primary',
                                'box' => 'success',
                                'rim' => 'warning',
                                'pack' => 'info',
                                'set' => 'gray',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'pcs' => 'Pieces',
                                'box' => 'Box',
                                'rim' => 'Rim',
                                'pack' => 'Pack',
                                'set' => 'Set',
                                default => $state,
                            }),
                        TextEntry::make('min_stock')
                            ->label('Stok Minimum')
                            ->numeric(),
                        TextEntry::make('price')
                            ->label('Harga Beli')
                            ->money('IDR'),
                    ]),

                Section::make('Stok')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('stock')
                            ->label('Stok Tersedia')
                            ->numeric()
                            ->color(fn (?Product $record): string => match (true) {
                                $record?->isOutOfStock => 'danger',
                                $record?->isLowStock => 'warning',
                                default => 'success',
                            })
                            ->weight(fn (?Product $record): string => match (true) {
                                $record?->isOutOfStock => 'bold',
                                $record?->isLowStock => 'bold',
                                default => 'normal',
                            }),
                        TextEntry::make('isLowStock')
                            ->label('Status Stok')
                            ->badge()
                            ->color(fn (bool $state, ?Product $record): string => match (true) {
                                $record?->isOutOfStock => 'danger',
                                $record?->isLowStock => 'warning',
                                default => 'success',
                            })
                            ->formatStateUsing(fn (bool $state, ?Product $record): string => match (true) {
                                $record?->isOutOfStock => 'Out of Stock',
                                $record?->isLowStock => 'Low Stock',
                                default => 'Normal',
                            }),
                        IconEntry::make('isOutOfStock')
                            ->label('Out of Stock')
                            ->boolean()
                            ->trueIcon('heroicon-o-x-circle')
                            ->falseIcon('heroicon-o-check-circle')
                            ->trueColor('danger')
                            ->falseColor('success'),
                    ]),

                Section::make('Gambar')
                    ->schema([
                        ImageEntry::make('image')
                            ->label('Gambar Produk')
                            ->height(200)
                            ->placeholder('Tidak ada gambar'),
                    ])
                    ->visible(fn (?Product $record) => $record?->image !== null),

                Section::make('Timestamp')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('created_at')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('updated_at')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('deleted_at')
                            ->dateTime()
                            ->placeholder('-')
                            ->visible(fn (Product $record): bool => $record->trashed()),
                    ]),
            ]);
    }
}

<?php

namespace App\Filament\Admin\Resources\Products\Schemas;

use App\Models\Product;
use Filament\Infolists\Components\BadgeEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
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
                            ->label('SKU'),
                        TextEntry::make('name')
                            ->label('Nama Produk'),
                        TextEntry::make('category.name')
                            ->label('Kategori'),
                        TextEntry::make('unit.name')
                            ->label('Satuan'),
                        TextEntry::make('min_stock')
                            ->label('Stok Minimum')
                            ->numeric(),
                        TextEntry::make('price')
                            ->label('Harga Jual')
                            ->money('IDR'),
                    ]),

                Section::make('Stok')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('stock.qty_available')
                            ->label('Tersedia')
                            ->numeric()
                            ->color(fn ($state, Product $record) => $state < $record->min_stock ? 'danger' : 'success')
                            ->weight(fn ($state, Product $record) => $state < $record->min_stock ? 'bold' : 'normal'),
                        BadgeEntry::make('is_low_stock')
                            ->label('Status')
                            ->colors([
                                'danger' => true,
                                'success' => false,
                            ])
                            ->formatStateUsing(fn (bool $state) => $state ? 'Low Stock' : 'OK'),
                    ]),

                Section::make('Gambar')
                    ->schema([
                        ImageEntry::make('image')
                            ->label('Gambar Produk')
                            ->height(200)
                            ->placeholder('Tidak ada gambar'),
                    ])
                    ->visible(fn (Product $record) => $record->image !== null),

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
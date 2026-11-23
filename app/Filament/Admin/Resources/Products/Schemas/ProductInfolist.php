<?php

namespace App\Filament\Admin\Resources\Products\Schemas;

use App\Models\Product;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

class ProductInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Produk')
                    ->icon('heroicon-o-information-circle')
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 12])
                            ->schema([
                                ImageEntry::make('image')
                                    ->label('Foto Produk')
                                    ->hiddenLabel()
                                    ->height(170)
                                    ->width(170)
                                    ->extraImgAttributes([
                                        'class' => 'rounded-xl object-contain border border-gray-200 bg-white dark:bg-gray-800 p-2 shadow-sm mx-auto sm:mx-0',
                                    ])
                                    ->columnSpan(['default' => 12, 'sm' => 3])
                                    ->visible(fn (?Product $record) => filled($record?->image)),

                                Grid::make(['default' => 2, 'md' => 4])
                                    ->columnSpan(fn (?Product $record) => filled($record?->image) ? ['default' => 12, 'sm' => 9] : 12)
                                    ->schema([
                                        TextEntry::make('name')
                                            ->label('Nama Produk')
                                            ->weight(FontWeight::Bold)
                                            ->size(TextSize::Large)
                                            ->columnSpanFull(),

                                        TextEntry::make('sku')
                                            ->label('Kode Barang (SKU)')
                                            ->badge()
                                            ->color('gray')
                                            ->copyable()
                                            ->icon('heroicon-m-qr-code'),

                                        TextEntry::make('category.name')
                                            ->label('Kategori')
                                            ->badge()
                                            ->icon('heroicon-m-tag')
                                            ->placeholder('-'),

                                        TextEntry::make('unit')
                                            ->label('Satuan')
                                            ->badge()
                                            ->color('info')
                                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                                'pcs' => 'Pieces (Pcs)',
                                                'box' => 'Box',
                                                'rim' => 'Rim',
                                                'pack' => 'Pack',
                                                'set' => 'Set',
                                                default => $state ?? '-',
                                            }),

                                        TextEntry::make('price')
                                            ->label('Harga Satuan Beli')
                                            ->money('IDR')
                                            ->weight(FontWeight::SemiBold)
                                            ->icon('heroicon-m-banknotes'),
                                    ]),
                            ]),
                    ]),

                Section::make('Status Stok & Valuasi Aset')
                    ->icon('heroicon-o-cube')
                    ->columns(['default' => 2, 'md' => 4])
                    ->schema([
                        TextEntry::make('stock')
                            ->label('Stok Saat Ini')
                            ->size(TextSize::Large)
                            ->weight(FontWeight::Bold)
                            ->suffix(fn (?Product $record): string => ' '.strtoupper($record?->unit ?? ''))
                            ->color(fn (?Product $record): string => match (true) {
                                $record?->isOutOfStock => 'danger',
                                $record?->isLowStock => 'warning',
                                default => 'success',
                            })
                            ->icon('heroicon-m-archive-box'),

                        TextEntry::make('min_stock')
                            ->label('Batas Minimum')
                            ->weight(FontWeight::SemiBold)
                            ->suffix(fn (?Product $record): string => ' '.strtoupper($record?->unit ?? ''))
                            ->icon('heroicon-m-shield-exclamation')
                            ->helperText('Batas peringatan restock'),

                        TextEntry::make('stock_status')
                            ->label('Status Ketersediaan')
                            ->badge()
                            ->getStateUsing(fn (?Product $record): string => match (true) {
                                $record?->isOutOfStock => 'Habis (Out of Stock)',
                                $record?->isLowStock => 'Menipis (Low Stock)',
                                default => 'Stok Aman (Normal)',
                            })
                            ->color(fn (?Product $record): string => match (true) {
                                $record?->isOutOfStock => 'danger',
                                $record?->isLowStock => 'warning',
                                default => 'success',
                            })
                            ->icon(fn (?Product $record): string => match (true) {
                                $record?->isOutOfStock => 'heroicon-m-x-circle',
                                $record?->isLowStock => 'heroicon-m-exclamation-triangle',
                                default => 'heroicon-m-check-circle',
                            }),

                        TextEntry::make('total_value')
                            ->label('Total Nilai Aset Stok')
                            ->money('IDR')
                            ->weight(FontWeight::Bold)
                            ->color('success')
                            ->icon('heroicon-m-calculator')
                            ->getStateUsing(fn (?Product $record): float => (float) (($record?->stock ?? 0) * ($record?->price ?? 0)))
                            ->helperText('Stok Saat Ini × Harga Beli'),
                    ]),

                Section::make('Waktu Pencatatan')
                    ->icon('heroicon-o-clock')
                    ->collapsible()
                    ->collapsed()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Didaftarkan Pada')
                            ->dateTime('d M Y, H:i', timezone: 'Asia/Jakarta')
                            ->since()
                            ->helperText(fn (?Product $record): string => $record?->created_at ? $record->created_at->timezone('Asia/Jakarta')->translatedFormat('l, d F Y - H:i').' WIB' : '-'),

                        TextEntry::make('updated_at')
                            ->label('Terakhir Diperbarui')
                            ->dateTime('d M Y, H:i', timezone: 'Asia/Jakarta')
                            ->since()
                            ->helperText(fn (?Product $record): string => $record?->updated_at ? $record->updated_at->timezone('Asia/Jakarta')->translatedFormat('l, d F Y - H:i').' WIB' : '-'),
                    ]),
            ]);
    }
}

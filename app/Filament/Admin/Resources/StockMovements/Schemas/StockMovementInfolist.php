<?php

namespace App\Filament\Admin\Resources\StockMovements\Schemas;

use App\Models\StockMovement;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StockMovementInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Mutasi Stok')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('type')
                            ->label('Tipe Mutasi')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'in' => 'success',
                                'out' => 'danger',
                                default => 'gray',
                            })
                            ->icon(fn (string $state): ?string => match ($state) {
                                'in' => 'heroicon-o-arrow-down-tray',
                                'out' => 'heroicon-o-arrow-up-tray',
                                default => null,
                            })
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'in' => 'Barang Masuk (Stock In)',
                                'out' => 'Barang Keluar (Stock Out)',
                                default => $state,
                            }),

                        TextEntry::make('product.name')
                            ->label('Produk')
                            ->weight('bold'),

                        TextEntry::make('product.sku')
                            ->label('SKU Produk')
                            ->placeholder('-'),

                        TextEntry::make('product.unit')
                            ->label('Satuan')
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'pcs' => 'Pieces (Pcs)',
                                'box' => 'Box',
                                'rim' => 'Rim',
                                'pack' => 'Pack',
                                'set' => 'Set',
                                default => $state,
                            }),

                        TextEntry::make('qty')
                            ->label('Jumlah')
                            ->numeric()
                            ->color(fn (StockMovement $record): string => match ($record->type) {
                                'in' => 'success',
                                'out' => 'danger',
                                default => 'gray',
                            })
                            ->weight('bold')
                            ->formatStateUsing(fn (int $state, StockMovement $record): string => match ($record->type) {
                                'in' => "+ {$state}",
                                'out' => "- {$state}",
                                default => (string) $state,
                            }),

                        TextEntry::make('unit_price')
                            ->label('Harga Satuan')
                            ->money('IDR'),

                        TextEntry::make('total_value')
                            ->label('Total Nilai Transaksi')
                            ->money('IDR')
                            ->getStateUsing(fn (StockMovement $record): float => $record->qty * $record->unit_price)
                            ->weight('bold')
                            ->color('primary'),

                        TextEntry::make('reference')
                            ->label('Referensi / Pihak Terkait')
                            ->placeholder('-'),

                        TextEntry::make('date')
                            ->label('Tanggal Transaksi')
                            ->date('d F Y'),

                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('created_at')
                            ->label('Dicatat Pada')
                            ->dateTime('d F Y, H:i', timezone: 'Asia/Jakarta')
                            ->suffix(' WIB')
                            ->placeholder('-'),
                    ]),
            ]);
    }
}

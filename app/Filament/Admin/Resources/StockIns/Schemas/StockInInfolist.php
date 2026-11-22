<?php

namespace App\Filament\Admin\Resources\StockIns\Schemas;

use App\Models\StockIn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class StockInInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Header')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('code')
                            ->label('Kode'),
                        TextEntry::make('supplier.name')
                            ->label('Supplier'),
                        TextEntry::make('date')
                            ->label('Tanggal')
                            ->date(),
                    ]),

                Section::make('Detail')
                    ->schema([
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('creator.name')
                            ->label('Dibuat Oleh'),
                    ])
                    ->columns(2),

                Section::make('Items')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('Daftar Barang')
                            ->schema([
                                TextEntry::make('product.name')
                                    ->label('Produk'),
                                TextEntry::make('qty')
                                    ->label('Qty')
                                    ->numeric()
                                    ->suffix(' pcs'),
                                TextEntry::make('unit_price')
                                    ->label('Harga Satuan')
                                    ->money('IDR'),
                                TextEntry::make('total_price')
                                    ->label('Total')
                                    ->money('IDR')
                                    ->getStateUsing(fn ($record) => $record->qty * $record->unit_price),
                            ])
                            ->columns(4),
                    ])
                    ->visible(fn (StockIn $record) => $record->items->count() > 0),
            ]);
    }
}
<?php

namespace App\Filament\Admin\Resources\StockOuts\Schemas;

use App\Models\Product;
use App\Models\Customer;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Schemas\Schema;

class StockOutForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Header section
                Select::make('customer_id')
                    ->label('Customer')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->createOptionForm([
                        TextInput::make('name')->required(),
                        TextInput::make('contact'),
                        Textarea::make('address')->columnSpanFull(),
                    ]),

                DatePicker::make('date')
                    ->label('Tanggal')
                    ->required()
                    ->default(now())
                    ->maxDate(now()),

                Textarea::make('notes')
                    ->label('Catatan')
                    ->columnSpanFull()
                    ->rows(3),

                // Items repeater
                Repeater::make('items')
                    ->label('Item Barang Keluar')
                    ->schema([
                        Select::make('product_id')
                            ->label('Produk')
                            ->options(
                                Product::query()
                                    ->whereHas('stock', fn ($q) => $q->where('qty_available', '>', 0))
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->helperText('Hanya produk dengan stok > 0'),

                        TextInput::make('qty')
                            ->label('Qty')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get, $state) {
                                $productId = $get('product_id');
                                if ($productId && $state) {
                                    $stock = \App\Models\Stock::where('product_id', $productId)->first();
                                    if ($stock && $state > $stock->qty_available) {
                                        // Validation will be handled on approve
                                    }
                                }
                            }),

                        TextInput::make('unit_price')
                            ->label('Harga Satuan')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->step(100)
                            ->prefix('Rp')
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get, $state) {
                                $productId = $get('product_id');
                                if ($productId && !$state) {
                                    $product = Product::find($productId);
                                    if ($product) {
                                        $set('unit_price', $product->price);
                                    }
                                }
                            }),
                    ])
                    ->columns(3)
                    ->addActionLabel('Tambah Item')
                    ->minItems(1)
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => 
                        $state['product_id'] 
                            ? Product::find($state['product_id'])?->name . ' x' . ($state['qty'] ?? 1)
                            : 'Item baru'
                    ),
            ]);
    }
}
<?php

namespace App\Filament\Admin\Resources\StockIns\Schemas;

use App\Models\Product;
use App\Models\Supplier;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Schemas\Schema;

class StockInForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Header section
                Select::make('supplier_id')
                    ->label('Supplier')
                    ->relationship('supplier', 'name')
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
                    ->label('Item Barang Masuk')
                    ->schema([
                        Select::make('product_id')
                            ->label('Produk')
                            ->options(Product::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get, $state) {
                                if ($state) {
                                    $product = Product::find($state);
                                    if ($product) {
                                        $set('unit_price', $product->price);
                                    }
                                }
                            }),

                        TextInput::make('qty')
                            ->label('Qty')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->default(1),

                        TextInput::make('unit_price')
                            ->label('Harga Satuan')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->step(100)
                            ->prefix('Rp'),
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
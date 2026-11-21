<?php

namespace App\Filament\Admin\Resources\Products\Schemas;

use App\Models\Category;
use App\Models\Unit;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('sku')
                    ->label('Kode Barang')
                    ->unique(ignoreRecord: true)
                    ->maxLength(50)
                    ->disabled()
                    ->dehydrated()
                    ->helperText('Auto-generated: KAT-SAT-XXXX'),

                TextInput::make('name')
                    ->required()
                    ->maxLength(255),

                Select::make('category_id')
                    ->label('Kategori')
                    ->options(Category::all()->pluck('name', 'id'))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->createOptionForm([
                        TextInput::make('name')->required(),
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->helperText('Auto-generated from name'),
                    ]),

                Select::make('unit_id')
                    ->label('Satuan')
                    ->options(Unit::all()->pluck('name', 'id'))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->createOptionForm([
                        TextInput::make('name')->required(),
                        TextInput::make('code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->helperText('e.g. pcs, box, kg'),
                    ]),

                TextInput::make('min_stock')
                    ->label('Stok Minimum')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->minValue(0)
                    ->helperText('Perkiraan otomatis jika stok di bawah ini'),

                TextInput::make('price')
                    ->label('Harga Beli')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->minValue(0)
                    ->step(100)
                    ->prefix('Rp')
                    ->helperText('Harga beli satuan'),

                FileUpload::make('image')
                    ->label('Gambar Produk')
                    ->image()
                    ->imageEditor()
                    ->directory('products')
                    ->maxSize(2048)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->columnSpanFull()
                    ->helperText('Max 2MB, format: JPG, PNG, WebP'),

                Section::make('Stok')
                    ->schema([
                        TextInput::make('stock.qty_available')
                            ->label('Stok Tersedia')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->helperText('Jumlah stok fisik yang tersedia'),
                    ])
                    ->collapsible(),
            ]);
    }
}
<?php

namespace App\Filament\Admin\Resources\Products\Schemas;

use App\Models\Category;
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
                Section::make('Informasi Produk')
                    ->schema([
                        TextInput::make('sku')
                            ->label('Kode Barang')
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->disabled(fn (string $context) => $context === 'edit')
                            ->dehydrated()
                            ->helperText('Auto-generated jika dikosongkan'),

                        TextInput::make('name')
                            ->label('Nama Barang')
                            ->required()
                            ->maxLength(255),

                        Select::make('category_id')
                            ->label('Kategori')
                            ->options(Category::pluck('name', 'id'))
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
                    ])->columns(2),

                Section::make('Stok & Harga')
                    ->schema([
                        Select::make('unit')
                            ->label('Satuan')
                            ->options([
                                'pcs' => 'Pieces (Pcs)',
                                'box' => 'Box',
                                'rim' => 'Rim',
                                'pack' => 'Pack',
                                'set' => 'Set',
                            ])
                            ->default('pcs')
                            ->required(),

                        TextInput::make('min_stock')
                            ->label('Stok Minimum')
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

                        TextInput::make('stock')
                            ->label('Stok Tersedia')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Otomatis diperbarui via mutasi stok'),
                    ])->columns(3),

                Section::make('Gambar')
                    ->schema([
                        FileUpload::make('image')
                            ->label('Gambar Produk')
                            ->image()
                            ->imageEditor()
                            ->directory('products')
                            ->maxSize(2048)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->columnSpanFull()
                            ->helperText('Max 2MB, format: JPG, PNG, WebP'),
                    ]),
            ]);
    }
}

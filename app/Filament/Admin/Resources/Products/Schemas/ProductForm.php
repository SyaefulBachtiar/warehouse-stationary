<?php

namespace App\Filament\Admin\Resources\Products\Schemas;

use App\Models\Category;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Barang')
                    ->description('Isi nama, kategori, dan satuan barang. Kode barang akan dibuat otomatis jika dikosongkan.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Barang')
                            ->placeholder('Contoh: Kertas A4 70gsm')
                            ->required()
                            ->maxLength(255),

                        Select::make('category_id')
                            ->label('Kategori')
                            ->placeholder('Pilih kategori...')
                            ->options(fn () => Category::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nama Kategori')
                                    ->required()
                                    ->maxLength(255),
                            ])
                            ->createOptionUsing(function (array $data): int {
                                $category = Category::create([
                                    'name' => $data['name'],
                                    'slug' => Str::slug($data['name']),
                                ]);

                                return $category->id;
                            }),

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

                        TextInput::make('sku')
                            ->label('Kode Barang (Opsional)')
                            ->placeholder('Otomatis jika dikosongkan')
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->disabled(fn (string $context) => $context === 'edit')
                            ->dehydrated()
                            ->helperText('Otomatis dibuat sesuai kategori jika kosong'),
                    ])->columns(2),

                Section::make('Harga & Pengaturan Stok')
                    ->schema([
                        TextInput::make('price')
                            ->label('Harga Beli Satuan')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->step(100)
                            ->prefix('Rp'),

                        TextInput::make('min_stock')
                            ->label('Batas Stok Minimum')
                            ->numeric()
                            ->default(10)
                            ->minValue(0)
                            ->helperText('Peringatan muncul jika stok ≤ angka ini'),

                        TextInput::make('stock')
                            ->label('Stok Saat Ini')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Diperbarui otomatis lewat Stock In / Out'),
                    ])->columns(3),

                Section::make('Foto Barang (Opsional)')
                    ->collapsible()
                    ->schema([
                        FileUpload::make('image')
                            ->label('Gambar Produk')
                            ->hiddenLabel()
                            ->image()
                            ->imageEditor()
                            ->directory('products')
                            ->maxSize(2048)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->columnSpanFull()
                            ->helperText('Maksimal 2MB (JPG, PNG, WebP)'),
                    ]),
            ]);
    }
}

<?php

namespace App\Filament\Admin\Resources\StockMovements\Schemas;

use App\Models\Product;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class StockMovementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Mutasi')
                    ->schema([
                        ToggleButtons::make('type')
                            ->label('Tipe Mutasi')
                            ->inline()
                            ->options([
                                'in' => 'Barang Masuk (Stock In)',
                                'out' => 'Barang Keluar (Stock Out)',
                            ])
                            ->colors([
                                'in' => 'success',
                                'out' => 'danger',
                            ])
                            ->icons([
                                'in' => 'heroicon-o-arrow-down-tray',
                                'out' => 'heroicon-o-arrow-up-tray',
                            ])
                            ->default('in')
                            ->required()
                            ->live(),

                        Select::make('product_id')
                            ->label('Produk')
                            ->options(
                                Product::query()
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->getSearchResultsUsing(function (string $search) {
                                return Product::query()
                                    ->where('name', 'like', "%{$search}%")
                                    ->orWhere('sku', 'like', "%{$search}%")
                                    ->orderBy('name')
                                    ->limit(50)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->helperText(function (Get $get): string {
                                $productId = $get('product_id');
                                if (! $productId) {
                                    return 'Pilih produk untuk melihat stok saat ini';
                                }
                                $product = Product::find($productId);
                                if (! $product) {
                                    return 'Produk tidak ditemukan';
                                }
                                $status = match (true) {
                                    $product->isOutOfStock => '⚠️ OUT OF STOCK',
                                    $product->isLowStock => '⚠️ LOW STOCK',
                                    default => 'OK',
                                };

                                return "Stok saat ini: {$product->stock} {$product->unit} ({$status})";
                            })
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state) {
                                if (! $state) {
                                    return;
                                }
                                $product = Product::find($state);
                                if ($product && ! $get('unit_price')) {
                                    $set('unit_price', $product->price);
                                }
                            }),

                        TextInput::make('qty')
                            ->label('Jumlah')
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->required()
                            ->live()
                            ->helperText(function (Get $get): ?string {
                                $type = $get('type');
                                $productId = $get('product_id');
                                $qty = $get('qty') ?? 1;

                                if ($type !== 'out' || ! $productId) {
                                    return null;
                                }

                                $product = Product::find($productId);
                                if (! $product) {
                                    return null;
                                }

                                if ($qty > $product->stock) {
                                    return "⚠️ Stok tidak cukup! Maksimal: {$product->stock} {$product->unit}";
                                }

                                return "Stok tersedia: {$product->stock} {$product->unit}";
                            }),

                        DatePicker::make('date')
                            ->label('Tanggal Transaksi')
                            ->default(now())
                            ->maxDate(now())
                            ->required()
                            ->displayFormat('d/m/Y'),
                    ])->columns(2),

                Section::make('Referensi & Finansial')
                    ->schema([
                        TextInput::make('reference')
                            ->label(function (Get $get): string {
                                return match ($get('type')) {
                                    'in' => 'Supplier / Pemasok',
                                    'out' => 'Customer / Unit Kerja',
                                    default => 'Referensi',
                                };
                            })
                            ->placeholder(function (Get $get): string {
                                return match ($get('type')) {
                                    'in' => 'Nama supplier, No. Surat Jalan / PO',
                                    'out' => 'Nama divisi, unit kerja, atau pemesan',
                                    default => 'Referensi transaksi',
                                };
                            })
                            ->maxLength(255),

                        TextInput::make('unit_price')
                            ->label('Harga Satuan (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->step(100)
                            ->default(0)
                            ->minValue(0)
                            ->live(),

                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2)
                            ->placeholder('Catatan tambahan atau keterangan keperluan...')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }
}

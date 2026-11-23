<?php

namespace App\Filament\Admin\Resources\StockMovements\Schemas;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use Filament\Actions\Action;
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
                        Select::make('reference')
                            ->label(fn (Get $get): string => match ($get('type')) {
                                'in' => 'Supplier / Pemasok',
                                'out' => 'Customer / Unit Kerja',
                                default => 'Referensi',
                            })
                            ->placeholder(fn (Get $get): string => match ($get('type')) {
                                'in' => 'Pilih supplier...',
                                'out' => 'Pilih customer atau unit kerja...',
                                default => 'Pilih referensi...',
                            })
                            ->options(function (Get $get): array {
                                return match ($get('type')) {
                                    'in' => Supplier::query()->orderBy('name')->pluck('name', 'name')->toArray(),
                                    'out' => Customer::query()->orderBy('name')->pluck('name', 'name')->toArray(),
                                    default => [],
                                };
                            })
                            ->searchable()
                            ->preload()
                            ->prefixIcon(fn (Get $get): string => match ($get('type')) {
                                'in' => 'heroicon-o-truck',
                                'out' => 'heroicon-o-user-group',
                                default => 'heroicon-o-document-text',
                            })
                            ->createOptionForm(function (Get $get): array {
                                if ($get('type') === 'in') {
                                    return [
                                        TextInput::make('name')
                                            ->label('Nama Supplier')
                                            ->required()
                                            ->maxLength(255)
                                            ->placeholder('Contoh: PT Sumber Makmur'),
                                        TextInput::make('contact')
                                            ->label('Kontak / No. Telepon')
                                            ->maxLength(100)
                                            ->placeholder('Contoh: 08123456789'),
                                        TextInput::make('address')
                                            ->label('Alamat')
                                            ->maxLength(255)
                                            ->placeholder('Contoh: Jakarta'),
                                    ];
                                }

                                return [
                                    TextInput::make('name')
                                        ->label('Nama Customer / Unit Kerja')
                                        ->required()
                                        ->maxLength(255)
                                        ->placeholder('Contoh: Divisi Keuangan / SDN 01'),
                                    TextInput::make('contact')
                                        ->label('Kontak / Penanggung Jawab')
                                        ->maxLength(100)
                                        ->placeholder('Contoh: Bpk. Ahmad (08123456)'),
                                    TextInput::make('address')
                                        ->label('Alamat / Lokasi')
                                        ->maxLength(255)
                                        ->placeholder('Contoh: Lantai 2 Gedung A'),
                                ];
                            })
                            ->createOptionUsing(function (Get $get, array $data): string {
                                if ($get('type') === 'in') {
                                    $supplier = Supplier::create($data);

                                    return $supplier->name;
                                }

                                $customer = Customer::create($data);

                                return $customer->name;
                            })
                            ->createOptionAction(function (Action $action, Get $get) {
                                $title = $get('type') === 'in' ? 'Tambah Supplier Baru' : 'Tambah Customer / Unit Kerja Baru';

                                return $action->modalHeading($title)->modalWidth('md');
                            }),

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

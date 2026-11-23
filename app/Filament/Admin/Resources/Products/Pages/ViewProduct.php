<?php

namespace App\Filament\Admin\Resources\Products\Pages;

use App\Filament\Admin\Resources\Products\ProductResource;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewProduct extends ViewRecord
{
    protected static string $resource = ProductResource::class;

    public function getTitle(): string
    {
        /** @var Product $record */
        $record = $this->getRecord();

        return $record->name;
    }

    public function getSubheading(): ?string
    {
        /** @var Product $record */
        $record = $this->getRecord();

        return "Kode Barang: {$record->sku} • Kategori: ".($record->category?->name ?? '-').' • Satuan: '.strtoupper($record->unit);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // ========== INFORMASI PRODUK ==========
                Section::make('Informasi Produk')
                    ->icon('heroicon-o-information-circle')
                    ->columnSpanFull()
                    ->schema([
                        Flex::make([
                            ImageEntry::make('image')
                                ->hiddenLabel()
                                ->imageSize(180)
                                ->extraImgAttributes(['class' => 'rounded-xl object-cover'])
                                ->grow(false),

                            Grid::make(['default' => 1, 'sm' => 2, 'xl' => 4])
                                ->schema([
                                    TextEntry::make('name')
                                        ->label('Nama Produk')
                                        ->weight('bold')
                                        ->size('lg')
                                        ->columnSpanFull(),

                                    TextEntry::make('sku')
                                        ->label('Kode Barang (SKU)')
                                        ->icon('heroicon-o-qr-code')
                                        ->badge()
                                        ->color('gray'),

                                    TextEntry::make('category.name')
                                        ->label('Kategori')
                                        ->icon('heroicon-o-tag')
                                        ->badge()
                                        ->color('danger'),

                                    TextEntry::make('unit')
                                        ->label('Satuan')
                                        ->badge()
                                        ->color('info'),

                                    TextEntry::make('price')
                                        ->label('Harga Satuan Beli')
                                        ->icon('heroicon-o-banknotes')
                                        ->money('IDR', locale: 'id')
                                        ->weight('bold'),
                                ]),
                        ])->from('md'),
                    ]),

                // ========== STATUS STOK & VALUASI ==========
                Section::make('Status Stok & Valuasi Aset')
                    ->icon('heroicon-o-cube')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2, 'xl' => 4])
                            ->schema([
                                TextEntry::make('stock')
                                    ->label('Stok Saat Ini')
                                    ->icon('heroicon-o-archive-box')
                                    ->size('lg')
                                    ->weight('bold')
                                    ->color(fn (Product $record) => $record->stock <= $record->min_stock ? 'danger' : 'success')
                                    ->formatStateUsing(fn ($state, Product $record) => number_format($state, 0, ',', '.').' '.strtoupper($record->unit)),

                                TextEntry::make('min_stock')
                                    ->label('Batas Minimum')
                                    ->icon('heroicon-o-shield-exclamation')
                                    ->weight('bold')
                                    ->formatStateUsing(fn ($state, Product $record) => number_format($state, 0, ',', '.').' '.strtoupper($record->unit))
                                    ->helperText('Batas peringatan restock'),

                                TextEntry::make('stock_status')
                                    ->label('Status Ketersediaan')
                                    ->badge()
                                    ->getStateUsing(fn (Product $record) => match (true) {
                                        $record->stock <= 0 => 'Stok Habis',
                                        $record->stock <= $record->min_stock => 'Stok Menipis',
                                        default => 'Stok Aman (Normal)',
                                    })
                                    ->color(fn (string $state) => match ($state) {
                                        'Stok Habis' => 'danger',
                                        'Stok Menipis' => 'warning',
                                        default => 'success',
                                    }),

                                TextEntry::make('asset_value')
                                    ->label('Total Nilai Aset Stok')
                                    ->icon('heroicon-o-calculator')
                                    ->getStateUsing(fn (Product $record) => $record->stock * $record->price)
                                    ->money('IDR', locale: 'id')
                                    ->weight('bold')
                                    ->color('success')
                                    ->helperText('Stok Saat Ini × Harga Beli'),
                            ]),
                    ]),

                // ========== WAKTU PENCATATAN ==========
                Section::make('Waktu Pencatatan')
                    ->icon('heroicon-o-clock')
                    ->columnSpanFull()
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            TextEntry::make('created_at')
                                ->label('Dibuat')
                                ->dateTime('d M Y, H:i')
                                ->placeholder('-'),
                            TextEntry::make('updated_at')
                                ->label('Diperbarui')
                                ->dateTime('d M Y, H:i')
                                ->placeholder('-'),
                        ]),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('stockIn')
                ->label('Stock In')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->modalHeading(fn (Product $record): string => "Stock In: {$record->name}")
                ->modalDescription(fn (Product $record): string => "Tambah stok masuk untuk produk {$record->name} (SKU: {$record->sku}).")
                ->modalIcon('heroicon-o-arrow-down-tray')
                ->modalSubmitActionLabel('Simpan Transaksi Masuk')
                ->modalWidth('lg')
                ->form([
                    Grid::make(2)->schema([
                        DatePicker::make('date')
                            ->label('Tanggal Masuk')
                            ->default(now())
                            ->maxDate(now())
                            ->required()
                            ->displayFormat('d/m/Y')
                            ->native(false)
                            ->prefixIcon('heroicon-o-calendar'),

                        Select::make('reference')
                            ->label('Supplier / Pemasok')
                            ->placeholder('Pilih...')
                            ->options(fn () => Supplier::query()->orderBy('name')->pluck('name', 'name'))
                            ->searchable()
                            ->preload()
                            ->prefixIcon('heroicon-o-truck')
                            ->createOptionForm([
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
                            ])
                            ->createOptionUsing(fn (array $data): string => Supplier::create($data)->name)
                            ->createOptionAction(fn (Action $action) => $action->modalHeading('Tambah Supplier Baru')->modalWidth('md')),

                        TextInput::make('qty')
                            ->label('Jumlah Masuk')
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->required()
                            ->prefixIcon('heroicon-o-plus')
                            ->suffix(fn (Product $record): string => $record->unit)
                            ->helperText('Jumlah fisik barang yang diterima'),

                        TextInput::make('unit_price')
                            ->label('Harga Satuan Beli (Rp)')
                            ->numeric()
                            ->minValue(0)
                            ->step(100)
                            ->prefix('Rp')
                            ->default(fn (Product $record) => $record->price)
                            ->helperText('Default terisi harga beli master produk'),

                        Textarea::make('notes')
                            ->label('Catatan')
                            ->placeholder('No. PO, No. Surat Jalan, atau catatan tambahan pengadaan...')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
                ])
                ->action(function (Product $record, array $data) {
                    $unitPrice = ! empty($data['unit_price']) ? $data['unit_price'] : $record->price;

                    StockMovement::create([
                        'product_id' => $record->id,
                        'type' => 'in',
                        'qty' => $data['qty'],
                        'unit_price' => $unitPrice,
                        'date' => $data['date'],
                        'reference' => $data['reference'] ?? null,
                        'notes' => $data['notes'] ?? null,
                    ]);

                    $record->increment('stock', $data['qty']);

                    Notification::make()
                        ->title('Stok Masuk Berhasil Ditambahkan')
                        ->body("Stok {$record->name} bertambah +{$data['qty']} {$record->unit}. Stok sekarang: {$record->fresh()->stock} {$record->unit}.")
                        ->success()
                        ->send();
                }),

            Action::make('stockOut')
                ->label('Stock Out')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('danger')
                ->modalHeading(fn (Product $record): string => "Stock Out: {$record->name}")
                ->modalDescription(fn (Product $record): string => "Catat pengeluaran barang untuk {$record->name}. Stok tersedia saat ini: {$record->stock} {$record->unit}.")
                ->modalIcon('heroicon-o-arrow-up-tray')
                ->modalSubmitActionLabel('Simpan Transaksi Keluar')
                ->modalWidth('lg')
                ->form([
                    Grid::make(2)->schema([
                        DatePicker::make('date')
                            ->label('Tanggal Keluar')
                            ->default(now())
                            ->maxDate(now())
                            ->required()
                            ->displayFormat('d/m/Y')
                            ->native(false)
                            ->prefixIcon('heroicon-o-calendar'),

                        Select::make('reference')
                            ->label('Customer / Unit Kerja')
                            ->placeholder('Pilih...')
                            ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'name'))
                            ->searchable()
                            ->preload()
                            ->prefixIcon('heroicon-o-user-group')
                            ->createOptionForm([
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
                            ])
                            ->createOptionUsing(fn (array $data): string => Customer::create($data)->name)
                            ->createOptionAction(fn (Action $action) => $action->modalHeading('Tambah Customer / Unit Kerja Baru')->modalWidth('md')),

                        TextInput::make('qty')
                            ->label('Jumlah Keluar')
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->required()
                            ->prefixIcon('heroicon-o-minus')
                            ->suffix(fn (Product $record): string => $record->unit)
                            ->helperText(fn (Product $record): string => "Maksimal yang bisa dikeluarkan: {$record->stock} {$record->unit}")
                            ->columnSpanFull(),

                        Textarea::make('notes')
                            ->label('Catatan Keperluan')
                            ->placeholder('Keterangan peruntukan barang, memo, atau nomor permintaan...')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
                ])
                ->action(function (Product $record, array $data) {
                    if ($data['qty'] > $record->stock) {
                        Notification::make()
                            ->title('Stok tidak mencukupi')
                            ->body("Stok {$record->name} tersisa {$record->stock} {$record->unit}, tidak dapat mengeluarkan {$data['qty']} {$record->unit}.")
                            ->danger()
                            ->send();

                        return;
                    }

                    StockMovement::create([
                        'product_id' => $record->id,
                        'type' => 'out',
                        'qty' => $data['qty'],
                        'unit_price' => $record->price,
                        'date' => $data['date'],
                        'reference' => $data['reference'] ?? null,
                        'notes' => $data['notes'] ?? null,
                    ]);

                    $record->decrement('stock', $data['qty']);

                    Notification::make()
                        ->title('Stok Keluar Berhasil Dicatat')
                        ->body("Stok {$record->name} berkurang -{$data['qty']} {$record->unit}. Sisa stok: {$record->fresh()->stock} {$record->unit}.")
                        ->success()
                        ->send();
                }),

            EditAction::make()
                ->label('Edit Produk')
                ->icon('heroicon-o-pencil-square'),
        ];
    }
}
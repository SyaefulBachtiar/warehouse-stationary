<?php

namespace App\Filament\Admin\Resources\Products\Tables;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                Product::query()->with(['category'])
            )
            ->columns([
                ImageColumn::make('image')
                    ->label('')
                    ->circular()
                    ->imageSize(36),

                TextColumn::make('name')
                    ->label('Nama Barang')
                    ->searchable(['name', 'sku'])
                    ->sortable()
                    ->weight('medium')
                    ->limit(40)
                    ->description(fn (Product $record): string => $record->sku),

                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('price')
                    ->label('Harga Beli')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('stock')
                    ->label('Stok')
                    ->badge()
                    ->default(0)
                    ->sortable()
                    ->color(fn (Product $record): string => match (true) {
                        $record->isOutOfStock => 'danger',
                        $record->isLowStock => 'warning',
                        default => 'success',
                    })
                    ->formatStateUsing(fn (int $state, Product $record): string => "{$state} {$record->unit}")
                    ->description(fn (Product $record): string => match (true) {
                        $record->isOutOfStock => 'Stok habis',
                        $record->isLowStock => "Menipis (min: {$record->min_stock})",
                        default => "Min: {$record->min_stock}",
                    }),

                TextColumn::make('sku')
                    ->label('Kode Barang')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('min_stock')
                    ->label('Min Stok')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i', timezone: 'Asia/Jakarta')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d/m/Y H:i', timezone: 'Asia/Jakarta')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('deleted_at')
                    ->label('Dihapus')
                    ->dateTime('d/m/Y H:i', timezone: 'Asia/Jakarta')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),

                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->options(Category::pluck('name', 'id'))
                    ->searchable()
                    ->preload(),

                SelectFilter::make('stock_status')
                    ->label('Status Stok')
                    ->options([
                        'normal' => 'Normal (stok > min)',
                        'low' => 'Low Stock (0 < stok ≤ min)',
                        'out' => 'Out of Stock (stok ≤ 0)',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if ($value === null || $value === '') {
                            return $query;
                        }

                        return match ($value) {
                            'normal' => $query->whereColumn('stock', '>', 'min_stock'),
                            'low' => $query->where('stock', '>', 0)
                                ->whereColumn('stock', '<=', 'min_stock'),
                            'out' => $query->where('stock', '<=', 0),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                Action::make('stockIn')
                    ->label('Stock In')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->size('sm')
                    ->modalHeading(fn (Product $record): string => "Stock In: {$record->name}")
                    ->modalDescription(fn (Product $record): string => "Catat barang masuk untuk {$record->name}. Stok saat ini: {$record->stock} {$record->unit}.")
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
                                ->createOptionUsing(function (array $data): string {
                                    $supplier = Supplier::create($data);

                                    return $supplier->name;
                                })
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
                            ->title('Stock In berhasil dicatat')
                            ->body("+{$data['qty']} {$record->unit} {$record->name} berhasil ditambahkan. Stok sekarang: {$record->fresh()->stock} {$record->unit}.")
                            ->success()
                            ->send();
                    }),

                Action::make('stockOut')
                    ->label('Stock Out')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('danger')
                    ->size('sm')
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
                                ->createOptionUsing(function (array $data): string {
                                    $customer = Customer::create($data);

                                    return $customer->name;
                                })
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
                            ->title('Stock Out berhasil dicatat')
                            ->body("-{$data['qty']} {$record->unit} {$record->name} berhasil dikeluarkan. Stok sekarang: {$record->fresh()->stock} {$record->unit}.")
                            ->success()
                            ->send();
                    }),

                ViewAction::make()
                    ->iconButton()
                    ->tooltip('Lihat Detail'),

                EditAction::make()
                    ->iconButton()
                    ->tooltip('Edit Barang'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->striped()
            ->defaultSort('name', 'asc')
            ->emptyStateHeading('Belum ada data barang')
            ->emptyStateDescription('Klik tombol "Tambah Barang" di kanan atas untuk mulai mencatat inventaris.')
            ->emptyStateIcon('heroicon-o-cube')
            ->paginated([10, 25, 50, 100, 'all']);
    }
}

<?php

namespace App\Filament\Admin\Resources\Products\Tables;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\BadgeColumn;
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
                    ->label('Gambar')
                    ->circular()
                    ->size(40),

                TextColumn::make('sku')
                    ->label('Kode Barang')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Nama Barang')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                BadgeColumn::make('unit')
                    ->label('Satuan')
                    ->colors([
                        'primary' => 'pcs',
                        'success' => 'box',
                        'warning' => 'rim',
                        'info' => 'pack',
                        'gray' => 'set',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pcs' => 'Pieces',
                        'box' => 'Box',
                        'rim' => 'Rim',
                        'pack' => 'Pack',
                        'set' => 'Set',
                        default => $state,
                    }),

                TextColumn::make('price')
                    ->label('Harga Beli')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('stock')
                    ->label('Stok Tersedia')
                    ->numeric()
                    ->default(0)
                    ->sortable()
                    ->color(fn (Product $record): string => match (true) {
                        $record->isOutOfStock => 'danger',
                        $record->isLowStock => 'warning',
                        default => 'success',
                    })
                    ->weight(fn (Product $record): string => match (true) {
                        $record->isOutOfStock => 'bold',
                        $record->isLowStock => 'bold',
                        default => 'normal',
                    })
                    ->formatStateUsing(fn (int $state, Product $record): string => $state.match (true) {
                        $record->isOutOfStock => ' ⚠️ Out of Stock',
                        $record->isLowStock => ' ⚠️ Low Stock',
                        default => '',
                    }),

                TextColumn::make('min_stock')
                    ->label('Min Stok')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('deleted_at')
                    ->dateTime()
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
                            'low' => $query->whereColumn('stock', '>', 0)
                                ->whereColumn('stock', '<=', 'min_stock'),
                            'out' => $query->whereColumn('stock', '<=', 0),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),

                Action::make('stockIn')
                    ->label('Stock In')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->form([
                        DatePicker::make('date')
                            ->label('Tanggal')
                            ->default(now())
                            ->required(),
                        TextInput::make('reference')
                            ->label('Referensi / Supplier')
                            ->placeholder('Nama supplier atau no. PO')
                            ->maxLength(255),
                        TextInput::make('qty')
                            ->label('Jumlah')
                            ->numeric()
                            ->minValue(1)
                            ->required(),
                        TextInput::make('unit_price')
                            ->label('Harga Satuan')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->step(100)
                            ->prefix('Rp')
                            ->helperText('Kosongkan untuk pakai harga beli produk'),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2),
                    ])
                    ->action(function (Product $record, array $data) {
                        $unitPrice = $data['unit_price'] ?? $record->price;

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
                            ->title('Stock In berhasil')
                            ->body("{$data['qty']} {$record->unit} {$record->name} ditambahkan ke stok. Stok sekarang: {$record->fresh()->stock}")
                            ->success()
                            ->send();
                    })
                    ->modalHeading('Stock In: {name}')
                    ->modalSubmitActionLabel('Simpan')
                    ->modalWidth('md'),

                Action::make('stockOut')
                    ->label('Stock Out')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('danger')
                    ->form([
                        DatePicker::make('date')
                            ->label('Tanggal')
                            ->default(now())
                            ->required(),
                        TextInput::make('reference')
                            ->label('Referensi / Customer / Unit Kerja')
                            ->placeholder('Nama customer atau unit kerja')
                            ->maxLength(255),
                        TextInput::make('qty')
                            ->label('Jumlah')
                            ->numeric()
                            ->minValue(1)
                            ->required(),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2),
                    ])
                    ->action(function (Product $record, array $data) {
                        if ($data['qty'] > $record->stock) {
                            Notification::make()
                                ->title('Stok tidak cukup')
                                ->body("Stok tersedia: {$record->stock}, diminta: {$data['qty']}")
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
                            ->title('Stock Out berhasil')
                            ->body("{$data['qty']} {$record->unit} {$record->name} dikeluarkan dari stok. Stok sekarang: {$record->fresh()->stock}")
                            ->success()
                            ->send();
                    })
                    ->modalHeading('Stock Out: {name}')
                    ->modalSubmitActionLabel('Simpan')
                    ->modalWidth('md')
                    ->requiresConfirmation(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->paginated([10, 25, 50, 100, 'all']);
    }
}

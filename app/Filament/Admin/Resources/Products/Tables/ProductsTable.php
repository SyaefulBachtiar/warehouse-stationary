<?php

namespace App\Filament\Admin\Resources\Products\Tables;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockIn;
use App\Models\StockInItem;
use App\Models\StockOut;
use App\Models\StockOutItem;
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
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                Product::query()->with(['category', 'unit', 'stock'])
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
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('unit.name')
                    ->label('Satuan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('min_stock')
                    ->label('Min Stok')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('price')
                    ->label('Harga Beli')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('stock.qty_available')
                    ->label('Stok Tersedia')
                    ->numeric()
                    ->default(0)
                    ->sortable()
                    ->color(fn ($state, ?Product $record) => $record && $state < ($record->min_stock ?? 0) ? 'danger' : 'success')
                    ->weight(fn ($state, ?Product $record) => $record && $state < ($record->min_stock ?? 0) ? 'bold' : 'normal'),

                BadgeColumn::make('is_low_stock')
                    ->label('Status Stok')
                    ->colors([
                        'danger' => true,
                        'success' => false,
                    ])
                    ->formatStateUsing(fn (bool $state) => $state ? 'Low Stock' : 'OK'),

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
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('unit_id')
                    ->label('Satuan')
                    ->relationship('unit', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('is_low_stock')
                    ->label('Status Stok')
                    ->options([
                        '1' => 'Low Stock',
                        '0' => 'Normal',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        // "All": jangan filter apa pun
                        if ($value === null || $value === '') {
                            return $query;
                        }

                        return $query->whereHas('stock', fn (Builder $q) => $value === '1'
                            ? $q->whereColumn('stocks.qty_available', '<', 'products.min_stock')
                            : $q->whereColumn('stocks.qty_available', '>=', 'products.min_stock'));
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
                        Select::make('supplier_id')
                            ->label('Supplier')
                            ->options(Supplier::pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(),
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
                            ->prefix('Rp'),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2),
                    ])
                    ->action(function (Product $record, array $data) {
                                            $code = 'IN-' . now()->format('Ymd') . '-' . Str::upper(Str::random(4));

                                            $stockIn = StockIn::create([
                                                'code' => $code,
                                                'supplier_id' => $data['supplier_id'],
                                                'date' => $data['date'],
                                                'notes' => $data['notes'] ?? null,
                                                'created_by' => Auth::id(),
                                            ]);

                        StockInItem::create([
                            'stock_in_id' => $stockIn->id,
                            'product_id' => $record->id,
                            'qty' => $data['qty'],
                            'unit_price' => $data['unit_price'] ?? 0,
                        ]);

                        $record->stock()->increment('qty_available', $data['qty']);

                        Notification::make()
                            ->title('Stock In berhasil')
                            ->body("{$data['qty']} {$record->unit?->name} {$record->name} ditambahkan ke stok.")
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
                        Select::make('customer_id')
                            ->label('Customer')
                            ->options(Customer::pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(),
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
                        $available = $record->stock?->qty_available ?? 0;
                        
                        if ($data['qty'] > $available) {
                            Notification::make()
                                ->title('Stok tidak cukup')
                                ->body("Stok tersedia: {$available}, diminta: {$data['qty']}")
                                ->danger()
                                ->send();
                            return;
                        }

                        $code = 'OUT-' . now()->format('Ymd') . '-' . Str::upper(Str::random(4));

                                                $stockOut = StockOut::create([
                                                    'code' => $code,
                                                    'customer_id' => $data['customer_id'],
                                                    'date' => $data['date'],
                                                    'notes' => $data['notes'] ?? null,
                                                    'created_by' => Auth::id(),
                                                ]);

                        StockOutItem::create([
                            'stock_out_id' => $stockOut->id,
                            'product_id' => $record->id,
                            'qty' => $data['qty'],
                            'unit_price' => $record->price ?? 0,
                        ]);

                        $record->stock()->decrement('qty_available', $data['qty']);

                        Notification::make()
                            ->title('Stock Out berhasil')
                            ->body("{$data['qty']} {$record->unit?->name} {$record->name} dikeluarkan dari stok.")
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
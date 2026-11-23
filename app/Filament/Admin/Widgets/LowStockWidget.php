<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Product;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Livewire\Attributes\On;

class LowStockWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    #[On('dashboard-filters-updated')]
    public function refreshWidget(): void
    {
        $this->resetPage();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
                    ->whereColumn('stock', '<=', 'min_stock')
                    ->with('category')
                    ->orderByRaw('(stock / NULLIF(min_stock, 0)) ASC')
            )
            ->columns([
                Tables\Columns\TextColumn::make('sku')
                    ->label('Kode Barang')
                    ->searchable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Produk')
                    ->searchable()
                    ->limit(40),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge(),

                Tables\Columns\TextColumn::make('unit')
                    ->label('Satuan')
                    ->badge(),

                Tables\Columns\TextColumn::make('stock')
                    ->label('Stok Saat Ini')
                    ->numeric()
                    ->color(fn ($state, $record) => $state === 0 ? 'danger' : 'warning')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('min_stock')
                    ->label('Min Stok')
                    ->numeric(),

                Tables\Columns\TextColumn::make('price')
                    ->label('Harga')
                    ->money('IDR')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Action::make('quickRestock')
                    ->label('Stock In')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->form([
                        TextInput::make('qty')
                            ->label('Jumlah')
                            ->numeric()
                            ->minValue(1)
                            ->required()
                            ->placeholder('Masukkan jumlah'),
                        TextInput::make('unit_price')
                            ->label('Harga Satuan')
                            ->numeric()
                            ->minValue(0)
                            ->step(100)
                            ->prefix('Rp')
                            ->placeholder('Harga beli per unit'),
                    ])
                    ->action(function (Product $record, array $data): void {
                        $record->stockMovements()->create([
                            'type' => 'in',
                            'qty' => $data['qty'],
                            'unit_price' => $data['unit_price'] ?? $record->price,
                            'date' => now(),
                            'reference' => 'Quick Restock dari Dashboard',
                            'notes' => 'Ditambahkan via Quick Restock di Low Stock Widget',
                        ]);

                        $record->increment('stock', $data['qty']);

                        Notification::make()
                            ->title('Stok ditambahkan')
                            ->body("{$data['qty']} {$record->unit} {$record->name} berhasil ditambahkan.")
                            ->success()
                            ->send();

                        $this->refreshWidget();
                    }),
            ])
            ->defaultSort('stock', 'asc')
            ->paginated(false);
    }
}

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

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'xl' => 1,
    ];

    #[On('dashboard-filters-updated')]
    public function refreshWidget(): void
    {
        $this->resetPage();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Perlu Segera Restock')
            ->description('Barang dengan stok di bawah atau sama dengan batas minimum.')
            ->query(
                Product::query()
                    ->whereColumn('stock', '<=', 'min_stock')
                    ->with('category')
                    ->orderByRaw('(stock / NULLIF(min_stock, 0)) ASC')
            )
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Barang')
                    ->searchable(['name', 'sku'])
                    ->weight('medium')
                    ->limit(32)
                    ->description(fn (Product $record): string => $record->sku.' • '.($record->category?->name ?? '-')),

                Tables\Columns\TextColumn::make('stock')
                    ->label('Stok / Min')
                    ->badge()
                    ->formatStateUsing(fn (int $state, Product $record): string => "{$state} / {$record->min_stock} {$record->unit}")
                    ->color(fn (int $state): string => $state <= 0 ? 'danger' : 'warning'),
            ])
            ->recordActions([
                Action::make('quickRestock')
                    ->label('Restock')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->size('sm')
                    ->modalHeading(fn (Product $record): string => "Restock: {$record->name}")
                    ->modalWidth('md')
                    ->form([
                        TextInput::make('qty')
                            ->label('Jumlah Masuk')
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->required()
                            ->suffix(fn (Product $record): string => $record->unit),
                        TextInput::make('unit_price')
                            ->label('Harga Satuan')
                            ->numeric()
                            ->minValue(0)
                            ->step(100)
                            ->prefix('Rp')
                            ->default(fn (Product $record) => $record->price),
                    ])
                    ->action(function (Product $record, array $data): void {
                        $record->stockMovements()->create([
                            'type' => 'in',
                            'qty' => $data['qty'],
                            'unit_price' => $data['unit_price'] ?? $record->price,
                            'date' => now(),
                            'reference' => 'Quick Restock dari Dashboard',
                            'notes' => 'Ditambahkan via Quick Restock di Dashboard',
                        ]);

                        $record->increment('stock', $data['qty']);

                        Notification::make()
                            ->title('Stok berhasil ditambahkan')
                            ->body("+{$data['qty']} {$record->unit} {$record->name}.")
                            ->success()
                            ->send();

                        $this->dispatch('dashboard-filters-updated');
                    }),
            ])
            ->emptyStateHeading('Semua stok aman')
            ->emptyStateDescription('Tidak ada barang yang menipis atau habis saat ini.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->defaultSort('stock', 'asc')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }
}

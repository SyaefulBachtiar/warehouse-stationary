<?php

namespace App\Filament\Admin\Resources\StockMovements\Tables;

use App\Models\Product;
use App\Models\StockMovement;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class StockMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                StockMovement::query()
                    ->with(['product.category'])
            )
            ->columns([
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'in' => 'success',
                        'out' => 'danger',
                        default => 'gray',
                    })
                    ->icon(fn (string $state): ?string => match ($state) {
                        'in' => 'heroicon-o-arrow-down-tray',
                        'out' => 'heroicon-o-arrow-up-tray',
                        default => null,
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'in' => 'Masuk',
                        'out' => 'Keluar',
                        default => $state,
                    })
                    ->sortable(),

                TextColumn::make('product.name')
                    ->label('Barang')
                    ->searchable()
                    ->sortable()
                    ->description(fn (StockMovement $record): string => $record->product?->sku ?? '-')
                    ->weight('medium'),

                TextColumn::make('qty')
                    ->label('Jumlah')
                    ->formatStateUsing(function (int $state, StockMovement $record): string {
                        $unit = $record->product?->unit ?? '';

                        return match ($record->type) {
                            'in' => "+ {$state} {$unit}",
                            'out' => "- {$state} {$unit}",
                            default => "{$state} {$unit}",
                        };
                    })
                    ->color(fn (StockMovement $record): string => match ($record->type) {
                        'in' => 'success',
                        'out' => 'danger',
                        default => 'gray',
                    })
                    ->weight('bold')
                    ->sortable(),

                TextColumn::make('reference')
                    ->label('Referensi')
                    ->searchable()
                    ->limit(30)
                    ->placeholder('-'),

                TextColumn::make('total_value')
                    ->label('Total Nilai')
                    ->money('IDR')
                    ->getStateUsing(fn (StockMovement $record): float => $record->qty * $record->unit_price)
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderByRaw("qty * unit_price {$direction}")),

                TextColumn::make('unit_price')
                    ->label('Harga Satuan')
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('notes')
                    ->label('Catatan')
                    ->limit(30)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Waktu Input')
                    ->dateTime('d/m/Y H:i', timezone: 'Asia/Jakarta')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipe Mutasi')
                    ->options([
                        'in' => 'Barang Masuk',
                        'out' => 'Barang Keluar',
                    ])
                    ->multiple(),

                SelectFilter::make('product_id')
                    ->label('Barang')
                    ->options(
                        Product::query()
                            ->orderBy('name')
                            ->pluck('name', 'id')
                    )
                    ->searchable()
                    ->preload()
                    ->multiple(),

                Filter::make('date_range')
                    ->label('Rentang Tanggal')
                    ->form([
                        DatePicker::make('from')
                            ->label('Dari Tanggal')
                            ->displayFormat('d/m/Y'),
                        DatePicker::make('until')
                            ->label('Sampai Tanggal')
                            ->displayFormat('d/m/Y'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators['from'] = 'Dari: '.Carbon::parse($data['from'])->format('d/m/Y');
                        }
                        if ($data['until'] ?? null) {
                            $indicators['until'] = 'Sampai: '.Carbon::parse($data['until'])->format('d/m/Y');
                        }

                        return $indicators;
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->iconButton()
                    ->tooltip('Lihat Detail'),

                DeleteAction::make()
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->iconButton()
                    ->tooltip('Batalkan Mutasi')
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Mutasi Stok')
                    ->modalDescription(function (StockMovement $record): string {
                        $typeLabel = $record->type === 'in' ? 'Masuk' : 'Keluar';

                        return "Apakah Anda yakin ingin membatalkan mutasi {$typeLabel} {$record->qty} {$record->product->unit} {$record->product->name}? Stok produk akan dikembalikan ke kondisi sebelumnya.";
                    })
                    ->action(function (StockMovement $record) {
                        if ($record->type === 'in') {
                            $record->product->decrement('stock', $record->qty);
                        } elseif ($record->type === 'out') {
                            $record->product->increment('stock', $record->qty);
                        }
                        $record->delete();

                        Notification::make()
                            ->title('Mutasi dibatalkan')
                            ->body("Stok {$record->product->name} telah dikembalikan.")
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Batalkan Terpilih')
                        ->action(function (iterable $records) {
                            foreach ($records as $record) {
                                if ($record->type === 'in') {
                                    $record->product->decrement('stock', $record->qty);
                                } elseif ($record->type === 'out') {
                                    $record->product->increment('stock', $record->qty);
                                }
                                $record->delete();
                            }
                        })
                        ->requiresConfirmation()
                        ->modalHeading('Batalkan Mutasi Terpilih')
                        ->modalDescription('Stok produk akan dikembalikan ke kondisi sebelumnya untuk setiap mutasi yang dibatalkan.'),
                ]),
            ])
            ->striped()
            ->emptyStateHeading('Belum ada riwayat mutasi')
            ->emptyStateDescription('Transaksi barang masuk atau keluar akan otomatis tercatat di sini.')
            ->emptyStateIcon('heroicon-o-arrows-right-left')
            ->paginated([10, 25, 50, 100, 'all'])
            ->defaultSort('date', 'desc');
    }
}

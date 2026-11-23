<?php

namespace App\Filament\Admin\Resources\Products\RelationManagers;

use App\Models\StockMovement;
use BackedEnum;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StockMovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'stockMovements';

    protected static ?string $title = 'Riwayat Keluar - Masuk Produk Ini';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedArrowsRightLeft;

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('reference')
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
                    ->placeholder('-'),

                TextColumn::make('total_value')
                    ->label('Total Nilai')
                    ->money('IDR')
                    ->getStateUsing(fn (StockMovement $record): float => (float) ($record->qty * $record->unit_price)),

                TextColumn::make('notes')
                    ->label('Catatan')
                    ->placeholder('-')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Waktu Dicatat')
                    ->dateTime('d/m/Y H:i', timezone: 'Asia/Jakarta')
                    ->sortable(),
            ])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([])
            ->striped()
            ->emptyStateHeading('Belum ada riwayat mutasi')
            ->emptyStateDescription('Gunakan tombol Stock In atau Stock Out di kanan atas untuk mencatat mutasi.')
            ->emptyStateIcon('heroicon-o-arrows-right-left')
            ->defaultSort('date', 'desc')
            ->paginated([5, 10, 25]);
    }
}

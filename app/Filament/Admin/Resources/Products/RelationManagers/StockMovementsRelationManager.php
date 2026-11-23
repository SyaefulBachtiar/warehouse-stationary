<?php

namespace App\Filament\Admin\Resources\Products\RelationManagers;

use App\Models\StockMovement;
use BackedEnum;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\BadgeColumn;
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

                BadgeColumn::make('type')
                    ->label('Tipe')
                    ->colors([
                        'success' => 'in',
                        'danger' => 'out',
                    ])
                    ->icons([
                        'in' => 'heroicon-o-arrow-down-tray',
                        'out' => 'heroicon-o-arrow-up-tray',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'in' => 'Masuk',
                        'out' => 'Keluar',
                        default => $state,
                    })
                    ->sortable(),

                TextColumn::make('qty')
                    ->label('Jumlah')
                    ->formatStateUsing(fn (int $state, StockMovement $record): string => match ($record->type) {
                        'in' => "+ {$state}",
                        'out' => "- {$state}",
                        default => (string) $state,
                    })
                    ->color(fn (StockMovement $record): string => match ($record->type) {
                        'in' => 'success',
                        'out' => 'danger',
                        default => 'gray',
                    })
                    ->weight('bold')
                    ->sortable(),

                TextColumn::make('reference')
                    ->label('Referensi / Pihak Terkait')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('unit_price')
                    ->label('Harga Satuan')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('total_value')
                    ->label('Total Nilai')
                    ->money('IDR')
                    ->getStateUsing(fn (StockMovement $record): float => (float) ($record->qty * $record->unit_price)),

                TextColumn::make('notes')
                    ->label('Catatan')
                    ->placeholder('-')
                    ->limit(40),

                TextColumn::make('created_at')
                    ->label('Waktu Dicatat')
                    ->dateTime('d/m/Y H:i', timezone: 'Asia/Jakarta')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
            ])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([])
            ->defaultSort('date', 'desc')
            ->paginated([5, 10, 25]);
    }
}

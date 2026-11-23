<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Pages\Dashboard\DashboardFilterService;
use App\Filament\Admin\Resources\StockMovements\StockMovementResource;
use App\Models\StockMovement;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

class RecentActivityWidget extends BaseWidget
{
    protected static ?int $sort = 3;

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
            ->heading('Aktivitas Terakhir')
            ->description('10 transaksi keluar-masuk barang terbaru.')
            ->query(
                StockMovement::query()
                    ->with('product')
                    ->latest('created_at')
            )
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'in' => 'Masuk',
                        'out' => 'Keluar',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'in' => 'success',
                        'out' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('activity')
                    ->label('Barang & Keterangan')
                    ->weight('medium')
                    ->getStateUsing(fn (StockMovement $record): string => match ($record->type) {
                        'in' => "+{$record->qty} ".($record->product?->unit ?? '').' '.($record->product?->name ?? 'Produk Dihapus'),
                        'out' => "-{$record->qty} ".($record->product?->unit ?? '').' '.($record->product?->name ?? 'Produk Dihapus'),
                        default => '-',
                    })
                    ->description(fn (StockMovement $record): string => $record->reference ?: '-')
                    ->url(fn (StockMovement $record): string => StockMovementResource::getUrl('view', ['record' => $record])),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->since()
                    ->timezone('Asia/Jakarta')
                    ->description(fn (StockMovement $record): string => $record->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB'),
            ])
            ->emptyStateHeading('Belum ada aktivitas')
            ->emptyStateDescription('Catat barang masuk atau keluar untuk melihat riwayat di sini.')
            ->emptyStateIcon('heroicon-o-arrows-right-left')
            ->defaultSort('created_at', 'desc')
            ->paginated(false);
    }

    public function getFilteredTableQuery(): Builder
    {
        $query = parent::getFilteredTableQuery();
        DashboardFilterService::applyDateFilter($query, 'date');

        return $query->limit(10);
    }
}

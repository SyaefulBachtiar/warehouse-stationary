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
                StockMovement::query()
                    ->with('product')
                    ->latest('created_at')
            )
            ->columns([
                Tables\Columns\IconColumn::make('type')
                    ->label('')
                    ->icon(fn (string $state): string => match ($state) {
                        'in' => 'heroicon-o-arrow-down-tray',
                        'out' => 'heroicon-o-arrow-up-tray',
                        default => 'heroicon-o-question-mark-circle',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'in' => 'success',
                        'out' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('activity')
                    ->label('Aktivitas')
                    ->weight('bold')
                    ->getStateUsing(fn (StockMovement $record): string => match ($record->type) {
                        'in' => "Masuk: +{$record->qty} ".($record->product?->unit ?? '').' '.($record->product?->name ?? 'Produk Dihapus'),
                        'out' => "Keluar: -{$record->qty} ".($record->product?->unit ?? '').' '.($record->product?->name ?? 'Produk Dihapus'),
                        default => '-',
                    })
                    ->url(fn (StockMovement $record): string => StockMovementResource::getUrl('view', ['record' => $record]))
                    ->openUrlInNewTab(),

                Tables\Columns\TextColumn::make('reference')
                    ->label('Detail')
                    ->color('gray')
                    ->default('-'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i', timezone: 'Asia/Jakarta')
                    ->timezone('Asia/Jakarta')
                    ->since()
                    ->description(fn (StockMovement $record): string => $record->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB'),
            ])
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

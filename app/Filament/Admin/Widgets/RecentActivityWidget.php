<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Pages\Dashboard\DashboardFilterService;
use App\Models\StockIn;
use App\Models\StockOut;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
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
                \App\Models\Product::query()->whereRaw('1=0')
            )
            ->columns([
                Tables\Columns\IconColumn::make('icon')
                    ->label('')
                    ->icon(fn ($record) => $record['icon'])
                    ->color(fn ($record) => $record['color']),

                Tables\Columns\TextColumn::make('label')
                    ->label('Aktivitas')
                    ->weight('bold')
                    ->url(fn ($record) => $record['url'])
                    ->openUrlInNewTab(),

                Tables\Columns\TextColumn::make('description')
                    ->label('Detail')
                    ->color('gray'),

                Tables\Columns\TextColumn::make('date')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->since(),
            ])
            ->records(fn () => $this->getActivities())
            ->paginated(false)
            ->defaultSort('date', 'desc');
    }

    protected function getActivities(): \Illuminate\Support\Collection
    {
        $filters = DashboardFilterService::getFilters();

        $stockInsQuery = StockIn::query()->latest('created_at');
        DashboardFilterService::applyDateFilter($stockInsQuery, 'date');
        $stockIns = $stockInsQuery
            ->limit(5)
            ->get()
            ->map(fn ($item) => [
                'type' => 'in',
                'icon' => 'heroicon-o-arrow-path',
                'color' => 'success',
                'label' => "Barang Masuk: {$item->code}",
                'description' => "{$item->supplier?->name} • {$item->items->count()} item",
                'date' => $item->created_at,
                'url' => \App\Filament\Admin\Resources\StockIns\StockInResource::getUrl('view', ['record' => $item]),
            ]);

        $stockOutsQuery = StockOut::query()->latest('created_at');
        DashboardFilterService::applyDateFilter($stockOutsQuery, 'date');
        $stockOuts = $stockOutsQuery
            ->limit(5)
            ->get()
            ->map(fn ($item) => [
                'type' => 'out',
                'icon' => 'heroicon-o-arrow-up-tray',
                'color' => 'danger',
                'label' => "Barang Keluar: {$item->code}",
                'description' => "{$item->customer?->name} • {$item->items->count()} item",
                'date' => $item->created_at,
                'url' => \App\Filament\Admin\Resources\StockOuts\StockOutResource::getUrl('view', ['record' => $item]),
            ]);

        return $stockIns
            ->concat($stockOuts)
            ->sortByDesc('date')
            ->take(10)
            ->values();
    }
}
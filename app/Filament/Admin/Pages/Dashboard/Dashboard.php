<?php

namespace App\Filament\Admin\Pages\Dashboard;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 1;

    public function getTitle(): string
    {
        return 'Dashboard';
    }

    public function getSubheading(): ?string
    {
        return 'Ringkasan stok gudang dan pergerakan barang terkini.';
    }

    public function mount(): void
    {
        $saved = DashboardFilterService::getFilters();

        $this->filters = [
            'start_date' => $saved['start_date']?->format('Y-m-d'),
            'end_date' => $saved['end_date']?->format('Y-m-d'),
        ];
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Filter Periode')
                ->description(fn (): string => $this->getActivePeriodSummary())
                ->icon(Heroicon::OutlinedCalendarDays)
                ->columnSpanFull()
                ->compact()
                ->collapsible()
                ->collapsed(fn (): bool => blank($this->filters['start_date'] ?? null) && blank($this->filters['end_date'] ?? null))
                ->schema([
                    Grid::make([
                        'default' => 1,
                        'md' => 2,
                    ])->schema([
                        DatePicker::make('start_date')
                            ->label('Tanggal Mulai')
                            ->placeholder('Pilih tanggal mulai')
                            ->prefixIcon(Heroicon::OutlinedCalendarDays)
                            ->native(false)
                            ->displayFormat('d/m/Y'),

                        DatePicker::make('end_date')
                            ->label('Tanggal Akhir')
                            ->placeholder('Pilih tanggal akhir')
                            ->prefixIcon(Heroicon::OutlinedCalendarDays)
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                    ]),
                ])
                ->footerActions([
                    Action::make('apply')
                        ->label('Terapkan Filter')
                        ->icon(Heroicon::OutlinedFunnel)
                        ->action(fn () => $this->applyFilters()),

                    Action::make('clear')
                        ->label('Reset ke Bulan Ini')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->color('gray')
                        ->action(fn () => $this->clearFilters()),
                ]),
        ]);
    }

    protected function getActivePeriodSummary(): string
    {
        $start = $this->filters['start_date'] ?? null;
        $end = $this->filters['end_date'] ?? null;

        if ($start && $end) {
            return 'Menampilkan mutasi: '.Carbon::parse($start)->format('d/m/Y').' – '.Carbon::parse($end)->format('d/m/Y');
        }

        if ($start) {
            return 'Menampilkan mutasi mulai '.Carbon::parse($start)->format('d/m/Y');
        }

        if ($end) {
            return 'Menampilkan mutasi sampai '.Carbon::parse($end)->format('d/m/Y');
        }

        return 'Menampilkan mutasi Bulan Ini — klik untuk ubah rentang tanggal.';
    }

    protected function applyFilters(): void
    {
        $this->resetErrorBag();

        $validator = Validator::make(
            $this->filters ?? [],
            [
                'start_date' => ['nullable', 'date'],
                'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            ],
            [
                'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->messages() as $field => $messages) {
                $this->addError("filters.{$field}", $messages[0]);
            }

            Notification::make()
                ->title('Filter tidak valid')
                ->body($validator->errors()->first())
                ->danger()
                ->send();

            return;
        }

        DashboardFilterService::setFilters(
            $this->filters['start_date'] ?? null,
            $this->filters['end_date'] ?? null,
        );

        Notification::make()->title('Filter periode diterapkan')->success()->send();

        $this->dispatch('dashboard-filters-updated');
    }

    protected function clearFilters(): void
    {
        $this->resetErrorBag();

        DashboardFilterService::clearFilters();

        $this->filters = ['start_date' => null, 'end_date' => null];

        Notification::make()->title('Filter dikembalikan ke Bulan Ini')->success()->send();

        $this->dispatch('dashboard-filters-updated');
    }
}

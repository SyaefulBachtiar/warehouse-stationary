<?php

namespace App\Filament\Admin\Pages\Dashboard;

use App\Filament\Admin\Pages\Dashboard\DashboardFilterService;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Actions;
use Filament\Actions\Action;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard implements HasForms
{
    use InteractsWithForms;

    public function mount(): void
    {
        // Initialize form with saved filters
        $this->form->fill(DashboardFilterService::getFilters());
    }

    public function getFiltersForm(): Schema
    {
        return $this->filtersForm($this->makeSchema());
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Filter Tanggal Dashboard')
                    ->columns(3)
                    ->schema([
                        DatePicker::make('start_date')
                            ->label('Tanggal Mulai')
                            ->placeholder('Semua waktu')
                            ->native(false)
                            ->displayFormat('d/m/Y'),

                        DatePicker::make('end_date')
                            ->label('Tanggal Akhir')
                            ->placeholder('Semua waktu')
                            ->native(false)
                            ->displayFormat('d/m/Y'),

                        Actions::make([
                            Action::make('apply')
                                ->label('Terapkan')
                                ->icon('heroicon-o-funnel')
                                ->color('primary')
                                ->action(fn (array $data) => $this->applyFilters($data)),

                            Action::make('clear')
                                ->label('Reset')
                                ->icon('heroicon-o-x-circle')
                                ->color('gray')
                                ->action(fn () => $this->clearFilters()),
                        ]),
                    ]),
            ]);
    }

    protected function applyFilters(array $data): void
    {
        DashboardFilterService::setFilters(
            $data['start_date'] ?? null,
            $data['end_date'] ?? null
        );

        Notification::make()
            ->title('Filter diterapkan')
            ->body('Semua widget dashboard sudah difilter.')
            ->success()
            ->send();

        $this->dispatch('dashboard-filters-updated');
    }

    protected function clearFilters(): void
    {
        DashboardFilterService::clearFilters();
        $this->form->fill([
            'start_date' => null,
            'end_date' => null,
        ]);

        Notification::make()
            ->title('Filter direset')
            ->body('Menampilkan semua data.')
            ->success()
            ->send();

        $this->dispatch('dashboard-filters-updated');
        $this->dispatch('filters-cleared');
    }
}
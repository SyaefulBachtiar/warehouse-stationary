<?php

namespace App\Filament\Admin\Pages\Dashboard;

use Carbon\Carbon;
use Illuminate\Support\Facades\Session;

class DashboardFilterService
{
    private const SESSION_KEY = 'dashboard_date_filter';

    public static function getFilters(): array
    {
        $filters = Session::get(self::SESSION_KEY, [
            'start_date' => null,
            'end_date' => null,
        ]);

        return [
            'start_date' => $filters['start_date'] ? Carbon::parse($filters['start_date']) : null,
            'end_date' => $filters['end_date'] ? Carbon::parse($filters['end_date']) : null,
        ];
    }

    public static function setFilters(?string $startDate, ?string $endDate): void
    {
        Session::put(self::SESSION_KEY, [
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
    }

    public static function clearFilters(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    public static function hasFilters(): bool
    {
        $filters = self::getFilters();
        return $filters['start_date'] !== null || $filters['end_date'] !== null;
    }

    public static function applyDateFilter($query, string $dateColumn = 'created_at')
    {
        $filters = self::getFilters();

        if ($filters['start_date']) {
            $query->whereDate($dateColumn, '>=', $filters['start_date']);
        }

        if ($filters['end_date']) {
            $query->whereDate($dateColumn, '<=', $filters['end_date']);
        }

        return $query;
    }
}
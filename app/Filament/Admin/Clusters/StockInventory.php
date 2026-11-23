<?php

namespace App\Filament\Admin\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

class StockInventory extends Cluster
{
    protected static ?string $navigationLabel = 'Manajemen Stok';

    protected static ?string $title = 'Manajemen Stok';

    protected static ?string $clusterBreadcrumb = 'Manajemen Stok';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?int $navigationSort = 2;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;
}

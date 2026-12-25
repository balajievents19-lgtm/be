<?php

namespace App\Filament\Clusters;

use App\Filament\Concerns\AuthorizesAdminModule;
use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class BillingCluster extends Cluster
{
    use AuthorizesAdminModule;

    protected static string $adminModule = 'billing';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Billing & Payments';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Billing & Payments';

    protected static ?string $slug = 'billing';
}

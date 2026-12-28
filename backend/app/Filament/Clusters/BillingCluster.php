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

    public static function canAccess(): bool
    {
        $user = \Illuminate\Support\Facades\Auth::user();

        if ($user === null || \App\Support\Staff\StaffPanelAccess::isRestrictedStaff($user)) {
            return false;
        }

        return $user->can('billing.view') || $user->can('estimates.view');
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Accounts';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Accounts';

    protected static ?string $clusterBreadcrumb = 'Accounts';

    protected static ?string $slug = 'billing';
}

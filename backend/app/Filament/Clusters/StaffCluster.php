<?php

namespace App\Filament\Clusters;

use App\Filament\Concerns\AuthorizesAdminModule;
use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class StaffCluster extends Cluster
{
    use AuthorizesAdminModule;

    protected static string $adminModule = 'staff';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Staff';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Staff Management';

    protected static ?string $slug = 'staff';
}

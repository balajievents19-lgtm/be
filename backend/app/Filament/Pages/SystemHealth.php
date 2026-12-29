<?php

namespace App\Filament\Pages;

use App\Support\Rbac\AdminModules;
use App\Support\SystemHealth as SystemHealthSnapshot;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class SystemHealth extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'System Health';

    protected static ?string $title = 'System Health';

    protected static ?string $slug = 'system-health';

    protected string $view = 'filament.pages.system-health';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasRole(AdminModules::ROLE_SUPER_ADMIN);
    }

    /**
     * @return array{checked_at: string, php: string, laravel_log: list<string>, crawl_ran_at: string|null, inquiry_captcha: bool, disk_free_mb: int|null}
     */
    public function snapshot(): array
    {
        return app(SystemHealthSnapshot::class)->snapshot();
    }
}

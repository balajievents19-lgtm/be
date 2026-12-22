<?php

namespace App\Filament\Pages\Analytics;

use App\Support\Analytics\AnalyticsAccess;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class AnalyticsHome extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'analytics';

    protected static ?string $title = 'Analytics';

    protected string $view = 'filament.pages.analytics.home';

    public static function canAccess(): bool
    {
        return AnalyticsAccess::canView(Auth::user());
    }

    public function mount(): void
    {
        $this->redirect(LiveVisitors::getUrl());
    }
}

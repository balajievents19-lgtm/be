<?php

namespace App\Filament\Pages\Seo;

use App\Filament\Clusters\SeoCluster;
use App\Filament\Concerns\AuthorizesAdminModule;
use App\Support\Seo\IndexCoverage;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class IndexStatus extends Page
{
    use AuthorizesAdminModule;

    protected static string $adminModule = 'seo';

    protected static ?string $cluster = SeoCluster::class;

    protected static ?string $navigationLabel = 'Index Status';

    protected static ?string $title = 'Index Status';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?string $slug = 'seo-index-status';

    protected string $view = 'filament.pages.seo.index-status';

    public function coverage(): IndexCoverage
    {
        return app(IndexCoverage::class);
    }

    /**
     * @return list<array{url: string, reason: string, solution: string, action: string, inspect: string|null}>
     */
    public function getFindings(): array
    {
        $coverage = $this->coverage();

        return array_map(function (array $finding) use ($coverage): array {
            $finding['inspect'] = $finding['action'] === 'inspect'
                ? $coverage->inspectUrl($finding['url'])
                : null;

            return $finding;
        }, $coverage->findings());
    }
}

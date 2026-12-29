<?php

namespace App\Filament\Pages\Seo;

use App\Filament\Clusters\SeoCluster;
use App\Filament\Concerns\AuthorizesAdminModule;
use App\Support\Seo\SiteCrawler;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class CrawlCheck extends Page
{
    use AuthorizesAdminModule;

    protected static string $adminModule = 'seo';

    protected static ?string $cluster = SeoCluster::class;

    protected static ?string $navigationLabel = 'Crawl Check';

    protected static ?string $title = 'Crawl Check';

    protected static ?int $navigationSort = 8;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static ?string $slug = 'seo-crawl-check';

    protected string $view = 'filament.pages.seo.crawl-check';

    /**
     * @var array{ran_at: string, site: string, ready: int, problems: int, pages: list<array<string, mixed>>}|null
     */
    public ?array $report = null;

    public function mount(): void
    {
        $this->report = app(SiteCrawler::class)->latest();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runCrawl')
                ->label('Run crawl now')
                ->icon(Heroicon::OutlinedArrowPath)
                ->action(function (): void {
                    $this->report = app(SiteCrawler::class)->run();

                    Notification::make()
                        ->title('Website crawl finished')
                        ->body($this->report['ready'].' ready, '.$this->report['problems'].' need attention.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function crawler(): SiteCrawler
    {
        return app(SiteCrawler::class);
    }
}

<?php

namespace App\Filament\Pages\Seo;

use App\Filament\Clusters\SeoCluster;
use App\Filament\Concerns\AuthorizesAdminModule;
use App\Filament\Support\WebsitePublishFields;
use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\Service;
use App\Models\Setting;
use App\Support\Seo\SeoAnalyzer as Analyzer;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class SeoAnalyzer extends Page
{
    use AuthorizesAdminModule;

    protected static string $adminModule = 'seo';

    protected static ?string $cluster = SeoCluster::class;

    protected static ?string $navigationLabel = 'SEO Analyzer';

    protected static ?string $title = 'SEO Analyzer';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $slug = 'seo-analyzer';

    protected string $view = 'filament.pages.seo.analyzer';

    /**
     * @return list<array{label: string, url: string, score: int, status: string, checks: list<array{label: string, ok: bool, detail: string}>}>
     */
    public function getRows(): array
    {
        $analyzer = app(Analyzer::class);
        $settings = Setting::singleton();
        $rows = [];

        $homeKeyword = trim((string) ($settings->homepage_seo_keywords ?: $settings->meta_keywords));
        $homeKeyword = $homeKeyword !== '' ? trim(explode(',', $homeKeyword)[0]) : 'wedding planning Jhunjhunu';
        $home = $analyzer->analyze(
            $settings->homepage_seo_title ?: $settings->meta_title,
            $settings->homepage_seo_description ?: $settings->meta_description,
            $homeKeyword,
            $settings->company_description,
            '',
        );
        $rows[] = [
            'label' => 'Homepage',
            'url' => WebsitePublishFields::previewUrl('/'),
            ...$home,
        ];

        Service::query()->active()->ordered()->get()->each(function (Service $service) use ($analyzer, &$rows): void {
            $keyword = trim((string) $service->seo_keywords);
            $keyword = $keyword !== '' ? trim(explode(',', $keyword)[0]) : (string) $service->name;
            $result = $analyzer->analyze(
                $service->seo_title ?: $service->name,
                $service->seo_description ?: $service->short_description,
                $keyword,
                $service->full_description ?: $service->short_description,
                $service->slug,
            );
            $rows[] = [
                'label' => 'Service: '.$service->name,
                'url' => WebsitePublishFields::previewUrl('/services/'.$service->slug),
                ...$result,
            ];
        });

        BlogPost::query()->published()->ordered()->get()->each(function (BlogPost $post) use ($analyzer, &$rows): void {
            $keyword = trim((string) ($post->focus_keyword ?: $post->seo_keywords));
            $keyword = $keyword !== '' ? trim(explode(',', $keyword)[0]) : '';
            $result = $analyzer->analyze(
                $post->seo_title ?: $post->title,
                $post->seo_description ?: $post->excerpt,
                $keyword,
                $post->content,
                $post->slug,
            );
            $rows[] = [
                'label' => 'Blog: '.$post->title,
                'url' => WebsitePublishFields::previewUrl('/blog/'.$post->slug),
                ...$result,
            ];
        });

        Faq::query()->active()->ordered()->limit(20)->get()->each(function (Faq $faq) use ($analyzer, &$rows): void {
            $result = $analyzer->analyze(
                $faq->seo_title ?: $faq->question,
                $faq->seo_description ?: Str::limit(strip_tags((string) $faq->answer), 160),
                '',
                null,
                $faq->slug,
                false,
            );
            $rows[] = [
                'label' => 'FAQ: '.$faq->question,
                'url' => WebsitePublishFields::previewUrl('/faq/'.$faq->slug),
                ...$result,
            ];
        });

        return $rows;
    }
}

<?php

namespace App\Filament\Pages\Seo;

use App\Filament\Clusters\SeoCluster;
use App\Filament\Concerns\AuthorizesAdminModule;
use App\Filament\Resources\BlogPosts\BlogPostResource;
use App\Filament\Support\WebsitePublishFields;
use App\Models\BlogPost;
use App\Support\Seo\ShareLinks;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class PublishShare extends Page
{
    use AuthorizesAdminModule;

    protected static string $adminModule = 'seo';

    protected static ?string $cluster = SeoCluster::class;

    protected static ?string $navigationLabel = 'Publish & Share';

    protected static ?string $title = 'Publish & Share';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected static ?string $slug = 'seo-publish';

    protected string $view = 'filament.pages.seo.publish-share';

    public function createPostUrl(): string
    {
        return BlogPostResource::getUrl('create');
    }

    public function rssUrl(): string
    {
        return WebsitePublishFields::previewUrl('/rss.xml');
    }

    /**
     * @return list<array{title: string, url: string, edit: string, links: array<string, string>}>
     */
    public function getPosts(): array
    {
        return BlogPost::query()
            ->published()
            ->ordered()
            ->limit(20)
            ->get()
            ->map(function (BlogPost $post): array {
                $url = WebsitePublishFields::previewUrl('/blog/'.$post->slug);

                return [
                    'title' => (string) $post->title,
                    'url' => $url,
                    'edit' => BlogPostResource::getUrl('edit', ['record' => $post]),
                    'links' => ShareLinks::for($url, (string) $post->title),
                ];
            })
            ->all();
    }
}

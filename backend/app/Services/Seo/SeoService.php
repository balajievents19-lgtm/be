<?php

namespace App\Services\Seo;

use App\Http\Resources\Api\GalleryCategoryResource;
use App\Models\BlogPost;
use App\Models\ExternalMedia;
use App\Models\Faq;
use App\Models\GalleryCategory;
use App\Models\GalleryItem;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Media\ExternalMediaUrl;
use App\Support\Brand;
use App\Support\ContentCache;
use App\Support\PublicCanonical;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SeoService
{
    public const SITEMAP_CACHE_KEY = 'seo.sitemap.xml';

    public const RSS_CACHE_KEY = 'seo.rss.xml';

    public const GLOBAL_SCHEMA_CACHE_KEY = 'seo.schema.global';

    protected ?Setting $settings = null;

    protected ?MetaBuilder $metaBuilder = null;

    protected ?SchemaBuilder $schemaBuilder = null;

    public function settings(): Setting
    {
        return $this->settings ??= Setting::singleton();
    }

    /**
     * Public website origin for canonical / OG / JSON-LD / sitemap locs.
     *
     * Precedence: SITE_URL|FRONTEND_URL (config seo.site_url) → settings.canonical_url → APP_URL.
     * Prefer the public frontend origin; do not rely on the API APP_URL in production.
     */
    public function siteUrl(): string
    {
        $settings = $this->settings();

        $url = config('seo.site_url')
            ?: $settings->canonical_url
            ?: config('app.url');

        $url = rtrim((string) $url, '/');
        $host = parse_url($url, PHP_URL_HOST);

        if (is_string($host) && in_array(strtolower($host), [
            'balajiroyalevents.com',
            'balajieventjjn.com',
            'www.balajieventjjn.com',
        ], true)) {
            return 'https://www.balajiroyalevents.com';
        }

        return $url;
    }

    public function appUrl(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    public function meta(): MetaBuilder
    {
        return $this->metaBuilder ??= new MetaBuilder($this->settings(), $this->siteUrl());
    }

    public function schema(): SchemaBuilder
    {
        return $this->schemaBuilder ??= new SchemaBuilder(
            $this->settings(),
            $this->siteUrl(),
            $this->meta()
        );
    }

    /**
     * Global Organization + LocalBusiness + WebSite graph (cached).
     *
     * @return list<array<string, mixed>>
     */
    public function globalSchemas(): array
    {
        $ttl = (int) config('seo.schema_cache_ttl', 3600);

        return Cache::remember(self::GLOBAL_SCHEMA_CACHE_KEY, $ttl, function () {
            return [
                $this->schema()->organization(),
                $this->schema()->localBusiness(),
                $this->schema()->webSite(),
            ];
        });
    }

    /**
     * Default website meta + global schemas.
     *
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forWebsite(): array
    {
        return [
            'meta' => $this->meta()->build([
                'canonical' => $this->siteUrl(),
                'type' => 'website',
            ]),
            'schema' => $this->globalSchemas(),
        ];
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forHome(): array
    {
        return ContentCache::remember(ContentCache::SEO_HOME, function () {
            $faqs = Faq::query()->active()->homepage()->ordered()->get();
            $settings = $this->settings();

            return [
                'meta' => $this->meta()->build([
                    'title' => $settings->homepage_seo_title,
                    'description' => $settings->homepage_seo_description,
                    'keywords' => $settings->homepage_seo_keywords,
                    'canonical' => '/',
                    'type' => 'website',
                ]),
                'schema' => array_values(array_filter([
                    ...$this->globalSchemas(),
                    $this->schema()->breadcrumb([
                        ['name' => 'Home', 'url' => '/'],
                    ]),
                    $this->schema()->faqPage($faqs),
                ])),
            ];
        });
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forAbout(): array
    {
        $settings = $this->settings();

        return $this->forStaticPage(
            '/about',
            'About Our Wedding Planning Team in Jhunjhunu',
            $settings->company_description ?: $settings->meta_description,
            $settings->imageUrl($settings->about_image)
        );
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forServicesIndex(): array
    {
        return $this->forStaticPage(
            '/services',
            'Wedding and Event Services in Jhunjhunu',
            'Explore '.$this->brand().' wedding and event services in Jhunjhunu, Mandawa, Alsisar and nearby Rajasthan.'
        );
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forService(Service $service): array
    {
        $path = '/services/'.$service->slug;

        return [
            'meta' => $this->meta()->build([
                'title' => $service->seo_title ?: ($service->name.' | '.(Brand::name($this->settings()->company_name))),
                'description' => $service->seo_description ?: $service->short_description,
                'keywords' => $service->seo_keywords,
                'canonical' => $path,
                'image' => $service->imageUrl($service->opengraph_image)
                    ?: $service->imageUrl($service->featured_image),
                'type' => 'website',
            ]),
            'schema' => [
                ...$this->globalSchemas(),
                $this->schema()->breadcrumb([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Services', 'url' => '/services'],
                    ['name' => $service->name, 'url' => $path],
                ]),
                $this->schema()->service($service),
            ],
        ];
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forPackages(): array
    {
        return $this->forStaticPage(
            '/packages',
            'Wedding Packages in Jhunjhunu, Mandawa & Alsisar',
            'Compare '.$this->brand().' wedding packages for Jhunjhunu, Mandawa and Alsisar, then enquire for current availability and pricing.'
        );
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forGalleryIndex(): array
    {
        return $this->forStaticPage(
            '/gallery',
            'Wedding and Event Gallery in Jhunjhunu',
            'Browse '.$this->brand().' wedding and celebration photos from Jhunjhunu, Mandawa, Alsisar and nearby Rajasthan.'
        );
    }

    /**
     * Category-first gallery SEO for /gallery/{slug}.
     *
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forGalleryCategory(GalleryCategory $category): array
    {
        $path = '/gallery/'.$category->slug;
        $company = Brand::name($this->settings()->company_name);

        $cover = $category->relationLoaded('items')
            ? $category->items->first()
            : $category->items()->active()->ordered()->first();

        $image = null;
        if ($cover instanceof GalleryItem) {
            $image = $cover->imageUrl($cover->opengraph_image)
                ?: $cover->imageUrl($cover->thumbnail ?: $cover->image);
        }

        return [
            'meta' => $this->meta()->build([
                'title' => $category->name.' Gallery in Jhunjhunu | '.$company,
                'description' => GalleryCategoryResource::readableDescription($category->description)
                    ?: ('Browse '.$category->name.' photos from '.$company.' in Jhunjhunu, Rajasthan.'),
                'canonical' => $path,
                'image' => $image,
                'type' => 'website',
            ]),
            'schema' => [
                ...$this->globalSchemas(),
                $this->schema()->breadcrumb([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Gallery', 'url' => '/gallery'],
                    ['name' => $category->name, 'url' => $path],
                ]),
            ],
        ];
    }

    /**
     * Legacy gallery item SEO (API compatibility). Public routes are category-first.
     *
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forGalleryItem(GalleryItem $item): array
    {
        $path = '/gallery/'.$item->slug;
        $image = $item->imageUrl($item->publicCoverPath() ?: $item->opengraph_image);

        return [
            'meta' => $this->meta()->build([
                'title' => $item->seo_title ?: ($item->title.' | Gallery | '.(Brand::name($this->settings()->company_name))),
                'description' => $item->seo_description ?: ($item->caption ?: $item->description),
                'keywords' => $item->seo_keywords,
                'canonical' => $path,
                'image' => $item->imageUrl($item->opengraph_image) ?: $image,
                'type' => $item->isVideo() ? 'video.other' : 'website',
            ]),
            'schema' => array_values(array_filter([
                ...$this->globalSchemas(),
                $this->schema()->breadcrumb([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Gallery', 'url' => '/gallery'],
                    ['name' => $item->title, 'url' => $path],
                ]),
                $item->isVideo() ? $this->schema()->galleryVideo($item) : ($image ? $this->schema()->galleryImage($item) : null),
            ])),
        ];
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forBlogIndex(): array
    {
        return $this->forStaticPage(
            '/blog',
            'Wedding Planning Blog from Jhunjhunu',
            'Wedding planning ideas, décor stories and celebration updates from '.$this->brand().' in Jhunjhunu, Rajasthan.'
        );
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forBlogPost(BlogPost $post): array
    {
        $path = '/blog/'.$post->slug;

        return [
            'meta' => $this->meta()->build([
                'title' => $post->seo_title ?: ($post->title.' | '.(Brand::name($this->settings()->company_name))),
                'description' => $post->seo_description ?: $post->excerpt,
                'keywords' => $post->seo_keywords
                    ?: (is_array($post->tags) ? implode(', ', $post->tags) : null),
                'canonical' => PublicCanonical::official($post->canonical_url, $path, $this->siteUrl()),
                'image' => $post->imageUrl($post->opengraph_image)
                    ?: $post->imageUrl($post->featured_image),
                'type' => 'article',
            ]),
            'schema' => [
                ...$this->globalSchemas(),
                $this->schema()->breadcrumb([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Blog', 'url' => '/blog'],
                    ['name' => $post->title, 'url' => $path],
                ]),
                $this->schema()->article($post),
            ],
        ];
    }

    /**
     * @param  iterable<Faq>|null  $faqs
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forFaqPage(?iterable $faqs = null): array
    {
        $faqs ??= Faq::query()->active()->ordered()->get();

        return [
            'meta' => $this->meta()->build([
                'title' => 'Wedding Planning FAQs for Jhunjhunu | '.(Brand::name($this->settings()->company_name)),
                'description' => 'Answers about '.$this->brand().' wedding services, Jhunjhunu office location, booking, and contact details.',
                'canonical' => '/faq',
                'type' => 'website',
            ]),
            'schema' => array_values(array_filter([
                ...$this->globalSchemas(),
                $this->schema()->breadcrumb([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'FAQ’s', 'url' => '/faq'],
                ]),
                $this->schema()->faqPage($faqs),
            ])),
        ];
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forFaqDetail(Faq $faq): array
    {
        $path = '/faq/'.$faq->slug;
        $company = Brand::name($this->settings()->company_name);
        $answer = $faq->plainAnswer();

        return [
            'meta' => $this->meta()->build([
                'title' => $faq->seo_title ?: ($faq->question.' | '.$company.' FAQ'),
                'description' => $faq->seo_description ?: (Str::limit($answer, 160) ?: null),
                'canonical' => $path,
                'type' => 'website',
            ]),
            'schema' => array_values(array_filter([
                ...$this->globalSchemas(),
                $this->schema()->breadcrumb([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'FAQ’s', 'url' => '/faq'],
                    ['name' => $faq->question, 'url' => $path],
                ]),
                $this->schema()->faqPage([$faq]),
            ])),
        ];
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forContact(): array
    {
        return $this->forStaticPage(
            '/contact',
            'Wedding Enquiry & Contact in Jhunjhunu',
            'Call, WhatsApp or send a wedding enquiry to '.$this->brand().' in Jhunjhunu, Rajasthan. Phone +91 9672155556.'
        );
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forEvents(): array
    {
        return $this->forStaticPage(
            '/events',
            'Wedding and Celebration Events in Jhunjhunu',
            'Wedding and celebration event highlights from '.$this->brand().' in Jhunjhunu, Mandawa, Alsisar and nearby Rajasthan.'
        );
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forMedia(): array
    {
        return $this->forStaticPage(
            '/media',
            'Wedding Videos and Media from Jhunjhunu',
            'Watch '.$this->brand().' wedding and event highlights from Jhunjhunu and nearby Rajasthan on YouTube and social platforms.'
        );
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forMediaItem(ExternalMedia $item): array
    {
        $path = '/media/'.$item->id;
        $title = Brand::rewrite($item->title) ?: 'Wedding Video';
        $description = Brand::rewrite($item->description)
            ?: ('Watch '.$title.' from '.$this->brand().' in Jhunjhunu, Rajasthan.');
        $image = $item->thumbnail_url;

        return [
            'meta' => $this->meta()->build([
                'title' => $title.' | '.$this->brand(),
                'description' => $description,
                'canonical' => $path,
                'image' => $image,
                'type' => 'video.other',
            ]),
            'schema' => array_values(array_filter([
                ...$this->globalSchemas(),
                $this->schema()->breadcrumb([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Media', 'url' => '/media'],
                    ['name' => $title, 'url' => $path],
                ]),
                $this->schema()->externalMediaVideo($item),
            ])),
        ];
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forPrivacy(): array
    {
        return $this->forStaticPage(
            '/privacy-policy',
            'Privacy Policy',
            'How '.$this->brand().' uses enquiry and customer information.'
        );
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forTerms(): array
    {
        return $this->forStaticPage(
            '/terms',
            'Terms & Conditions',
            'Website terms for using '.$this->brand().' online services and enquiry forms.'
        );
    }

    /**
     * @return array{meta: array<string, mixed>, schema: list<array<string, mixed>>}
     */
    public function forStaticPage(
        string $path,
        string $title,
        ?string $description = null,
        ?string $image = null,
    ): array {
        $normalized = '/'.ltrim($path === '/' ? '' : $path, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/') ?: '/';
        }

        return [
            'meta' => $this->meta()->build([
                'title' => $title.' | '.(Brand::name($this->settings()->company_name)),
                'description' => $description,
                'canonical' => $normalized === '/' ? $this->siteUrl() : $normalized,
                'image' => $image,
                'type' => 'website',
            ]),
            'schema' => [
                ...$this->globalSchemas(),
                $this->schema()->breadcrumb([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => $title, 'url' => $normalized],
                ]),
            ],
        ];
    }

    public function sitemapXml(): string
    {
        if ($this->settings()->sitemap_enabled === false) {
            return '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>';
        }

        $ttl = (int) config('seo.sitemap_cache_ttl', 3600);

        return Cache::remember(self::SITEMAP_CACHE_KEY, $ttl, function () {
            return $this->buildSitemapXml();
        });
    }

    public function rssXml(): string
    {
        $ttl = (int) config('seo.sitemap_cache_ttl', 3600);

        return Cache::remember(self::RSS_CACHE_KEY, $ttl, function () {
            return $this->buildRssXml();
        });
    }

    public function robotsTxt(): string
    {
        $settings = $this->settings();
        $sitemapHost = $this->siteUrl() ?: $this->appUrl();
        $robots = $settings->robots ?: config('seo.default_robots', 'index, follow');
        $allowIndexing = ! Str::contains(Str::lower($robots), 'noindex');

        $lines = [
            'User-agent: *',
            $allowIndexing ? 'Allow: /' : 'Disallow: /',
            'Disallow: /admin',
            'Disallow: /admin/',
            'Disallow: /livewire',
            'Disallow: /livewire/',
            'Disallow: /account',
            'Disallow: /account/',
            'Disallow: /login',
            'Disallow: /login/',
            'Disallow: /register',
            'Disallow: /register/',
            'Disallow: /forgot-password',
            'Disallow: /forgot-password/',
            'Disallow: /reset-password',
            'Disallow: /reset-password/',
            'Disallow: /api',
            'Disallow: /api/',
            '',
        ];

        if ($settings->sitemap_enabled !== false) {
            $lines[] = 'Sitemap: '.$sitemapHost.'/sitemap.xml';
            $lines[] = '';
        }

        $extra = trim((string) $settings->robots_txt_extra);
        if ($extra !== '') {
            $lines[] = $extra;
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    public function clearCache(): void
    {
        Cache::forget(self::SITEMAP_CACHE_KEY);
        Cache::forget(self::RSS_CACHE_KEY);
        Cache::forget(self::GLOBAL_SCHEMA_CACHE_KEY);
        Cache::forget(ContentCache::SEO_HOME);
        Cache::forget(ContentCache::SEO_WEBSITE);
        $this->settings = null;
        $this->metaBuilder = null;
        $this->schemaBuilder = null;
    }

    private function buildSitemapXml(): string
    {
        $urls = [];

        foreach (config('seo.static_pages', []) as $page) {
            $urls[] = [
                'loc' => $this->meta()->absolute($page['path'] ?? '/'),
                'changefreq' => $page['changefreq'] ?? 'monthly',
                'priority' => $page['priority'] ?? '0.5',
                'lastmod' => now()->toAtomString(),
            ];
        }

        Service::query()
            ->active()
            ->ordered()
            ->select(['id', 'slug', 'updated_at'])
            ->each(function (Service $service) use (&$urls): void {
                $urls[] = [
                    'loc' => $this->meta()->absolute('/services/'.$service->slug),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                    'lastmod' => optional($service->updated_at)->toAtomString() ?: now()->toAtomString(),
                ];
            });

        // Category-first public gallery routes: /gallery/{category-slug}
        GalleryCategory::query()
            ->active()
            ->ordered()
            ->select(['id', 'slug', 'updated_at'])
            ->each(function (GalleryCategory $category) use (&$urls): void {
                $urls[] = [
                    'loc' => $this->meta()->absolute('/gallery/'.$category->slug),
                    'changefreq' => 'weekly',
                    'priority' => '0.6',
                    'lastmod' => optional($category->updated_at)->toAtomString() ?: now()->toAtomString(),
                ];
            });

        BlogPost::query()
            ->published()
            ->ordered()
            ->select(['id', 'slug', 'updated_at', 'published_at', 'status'])
            ->each(function (BlogPost $post) use (&$urls): void {
                $urls[] = [
                    'loc' => $this->meta()->absolute('/blog/'.$post->slug),
                    'changefreq' => 'weekly',
                    'priority' => '0.7',
                    'lastmod' => optional($post->updated_at)->toAtomString() ?: now()->toAtomString(),
                ];
            });

        Faq::query()
            ->active()
            ->ordered()
            ->select(['id', 'slug', 'updated_at', 'status'])
            ->each(function (Faq $faq) use (&$urls): void {
                $urls[] = [
                    'loc' => $this->meta()->absolute('/faq/'.$faq->slug),
                    'changefreq' => 'monthly',
                    'priority' => '0.5',
                    'lastmod' => optional($faq->updated_at)->toAtomString() ?: now()->toAtomString(),
                ];
            });

        ExternalMedia::query()
            ->active()
            ->ordered()
            ->get()
            ->each(function (ExternalMedia $item) use (&$urls): void {
                $resolved = ExternalMediaUrl::resolve((string) $item->url, $item->provider);
                if (($resolved['mode'] ?? null) !== 'embed' || blank($resolved['embed_url'] ?? null)) {
                    return;
                }

                $urls[] = [
                    'loc' => $this->meta()->absolute('/media/'.$item->id),
                    'changefreq' => 'monthly',
                    'priority' => '0.5',
                    'lastmod' => optional($item->updated_at)->toAtomString() ?: now()->toAtomString(),
                ];
            });

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($urls as $url) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>'.e($url['loc']).'</loc>';
            $xml[] = '    <lastmod>'.e($url['lastmod']).'</lastmod>';
            $xml[] = '    <changefreq>'.e($url['changefreq']).'</changefreq>';
            $xml[] = '    <priority>'.e($url['priority']).'</priority>';
            $xml[] = '  </url>';
        }

        $xml[] = '</urlset>';

        return implode("\n", $xml)."\n";
    }

    private function buildRssXml(): string
    {
        $site = $this->siteUrl();
        $brand = $this->brand();
        $description = (string) ($this->settings()->meta_description ?: $this->settings()->company_description ?: $brand);

        $items = [];
        BlogPost::query()
            ->published()
            ->ordered()
            ->limit(30)
            ->get(['id', 'title', 'slug', 'excerpt', 'seo_description', 'published_at', 'updated_at'])
            ->each(function (BlogPost $post) use (&$items, $site): void {
                $url = $site.'/blog/'.$post->slug;
                $summary = trim((string) ($post->seo_description ?: $post->excerpt ?: $post->title));
                $published = optional($post->published_at)->toRssString() ?: now()->toRssString();

                $items[] = '    <item>';
                $items[] = '      <title>'.e($post->title).'</title>';
                $items[] = '      <link>'.e($url).'</link>';
                $items[] = '      <guid isPermaLink="true">'.e($url).'</guid>';
                $items[] = '      <pubDate>'.e($published).'</pubDate>';
                $items[] = '      <description>'.e($summary).'</description>';
                $items[] = '    </item>';
            });

        $xml = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<rss version="2.0">',
            '  <channel>',
            '    <title>'.e($brand).'</title>',
            '    <link>'.e($site.'/blog').'</link>',
            '    <description>'.e($description).'</description>',
            '    <language>en-IN</language>',
            ...$items,
            '  </channel>',
            '</rss>',
        ];

        return implode("\n", $xml)."\n";
    }

    private function brand(): string
    {
        return Brand::name($this->settings()->company_name);
    }
}

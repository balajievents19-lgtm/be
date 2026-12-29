<?php

namespace Tests\Feature\Seo;

use App\Support\Seo\SiteCrawler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesWebsiteContent;
use Tests\TestCase;

class SiteCrawlerTest extends TestCase
{
    use CreatesWebsiteContent;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seedSettings([
            'canonical_url' => 'https://frontend.test',
            'sitemap_enabled' => true,
            'robots' => 'index, follow',
        ]);
        config(['seo.site_url' => 'https://frontend.test']);
    }

    public function test_ready_pages_are_saved_in_the_crawl_report(): void
    {
        Http::fake(function ($request) {
            $url = $request->url();

            if (str_ends_with($url, '/robots.txt')) {
                return Http::response("User-agent: *\nAllow: /\nSitemap: https://frontend.test/sitemap.xml\n", 200);
            }

            if (str_ends_with($url, '/sitemap.xml')) {
                return Http::response('<?xml version="1.0"?><urlset><loc>https://frontend.test/</loc></urlset>', 200);
            }

            $canonical = rtrim($url, '/') === 'https://frontend.test' ? 'https://frontend.test' : $url;

            return Http::response(
                '<html><head><title>Balaji Royal Events</title><link rel="canonical" href="'.$canonical.'"><meta name="robots" content="index, follow"></head></html>',
                200,
            );
        });

        $report = app(SiteCrawler::class)->run();

        $this->assertGreaterThan(0, $report['ready']);
        $this->assertSame(0, $report['problems']);
        $this->assertNotNull(app(SiteCrawler::class)->latest());
        $this->assertTrue(collect($report['pages'])->every(fn (array $page): bool => $page['ready'] === true));
    }

    public function test_noindex_and_missing_pages_are_reported_with_a_solution(): void
    {
        Http::fake(function ($request) {
            $url = $request->url();

            if (str_ends_with($url, '/robots.txt')) {
                return Http::response("User-agent: *\nAllow: /\nSitemap: https://frontend.test/sitemap.xml\n", 200);
            }

            if (str_ends_with($url, '/sitemap.xml')) {
                return Http::response('<?xml version="1.0"?><urlset><loc>https://frontend.test/</loc></urlset>', 200);
            }

            if (rtrim($url, '/') === 'https://frontend.test') {
                return Http::response(
                    '<html><head><title>Home</title><link rel="canonical" href="https://frontend.test"><meta name="robots" content="noindex, follow"></head></html>',
                    200,
                );
            }

            return Http::response('missing', 404);
        });

        $report = app(SiteCrawler::class)->run();
        $home = collect($report['pages'])->firstWhere('url', 'https://frontend.test');
        $about = collect($report['pages'])->firstWhere('url', 'https://frontend.test/about');

        $this->assertGreaterThan(0, $report['problems']);
        $this->assertFalse($home['ready']);
        $this->assertStringContainsString('not to index', $home['reason']);
        $this->assertNotSame('', $home['solution']);
        $this->assertFalse($about['ready']);
        $this->assertSame(404, $about['status']);
    }

    public function test_production_crawl_reads_loopback_instead_of_the_public_site(): void
    {
        $this->app['env'] = 'production';
        $requested = [];

        Http::fake(function ($request) use (&$requested) {
            $requested[] = $request->url();
            $url = $request->url();

            if (str_contains($url, '/robots.txt')) {
                return Http::response("User-agent: *\nAllow: /\nSitemap: https://frontend.test/sitemap.xml\n", 200);
            }

            if (str_contains($url, '/sitemap.xml')) {
                return Http::response('<?xml version="1.0"?><urlset><loc>https://frontend.test/</loc></urlset>', 200);
            }

            return Http::response(
                '<html><head><title>Balaji Royal Events</title><link rel="canonical" href="https://frontend.test"><meta name="robots" content="index, follow"></head></html>',
                200,
            );
        });

        app(SiteCrawler::class)->run();

        $this->assertContains('http://127.0.0.1:8000/robots.txt', $requested);
        $this->assertContains('http://127.0.0.1:8000/sitemap.xml', $requested);
        $this->assertContains('http://127.0.0.1:3002/', $requested);
        $this->assertFalse(collect($requested)->contains(fn (string $url): bool => str_starts_with($url, 'https://frontend.test')));
    }
}

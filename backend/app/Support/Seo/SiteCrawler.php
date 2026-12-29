<?php

namespace App\Support\Seo;

use App\Services\Seo\SeoService;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Crawls this website's own sitemap URLs and records whether each page is ready
 * for Google. This does not make Google crawl or index a page.
 */
final class SiteCrawler
{
    public const REPORT_PATH = 'seo/crawl-report.json';

    public const USER_AGENT = 'BalajiRoyalEvents-CrawlCheck/1.0';

    public function __construct(private SeoService $seo) {}

    /**
     * @return array{ran_at: string, site: string, ready: int, problems: int, pages: list<array<string, mixed>>}|null
     */
    public function latest(): ?array
    {
        if (! Storage::disk('local')->exists(self::REPORT_PATH)) {
            return null;
        }

        $decoded = json_decode((string) Storage::disk('local')->get(self::REPORT_PATH), true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return array{ran_at: string, site: string, ready: int, problems: int, pages: list<array<string, mixed>>}
     */
    public function run(): array
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(180);
        }

        $site = rtrim($this->seo->siteUrl(), '/');
        $targets = $this->targets($site);
        $pages = [];

        foreach ($targets as $target) {
            $pages[] = $this->inspect($target, $this->fetch($target['url']), $site);
        }

        $ready = count(array_filter($pages, fn (array $page): bool => $page['ready'] === true));
        $report = [
            'ran_at' => now()->timezone(config('app.timezone'))->toDateTimeString(),
            'site' => $site,
            'ready' => $ready,
            'problems' => count($pages) - $ready,
            'pages' => $pages,
        ];

        Storage::disk('local')->put(self::REPORT_PATH, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return $report;
    }

    public function sitemapSubmitUrl(): string
    {
        return 'https://search.google.com/search-console/sitemaps?resource_id='.rawurlencode(IndexCoverage::PROPERTY);
    }

    public function inspectUrl(): string
    {
        return 'https://search.google.com/search-console/inspect?resource_id='.rawurlencode(IndexCoverage::PROPERTY);
    }

    /**
     * @return list<array{url: string, kind: string}>
     */
    private function targets(string $site): array
    {
        $targets = [
            ['url' => $site.'/robots.txt', 'kind' => 'robots'],
            ['url' => $site.'/sitemap.xml', 'kind' => 'sitemap'],
        ];

        foreach ($this->sitemapUrls() as $url) {
            if ($this->isOwnUrl($url, $site)) {
                $targets[] = ['url' => $url, 'kind' => 'page'];
            }
        }

        return $targets;
    }

    /**
     * @return list<string>
     */
    private function sitemapUrls(): array
    {
        $xml = $this->seo->sitemapXml();
        preg_match_all('#<loc>\s*([^<]+)\s*</loc>#i', $xml, $matches);

        return array_values(array_unique(array_map('trim', $matches[1] ?? [])));
    }

    private function fetch(string $url): Response|Throwable|null
    {
        $last = null;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                return Http::timeout(20)
                    ->connectTimeout(8)
                    ->withHeaders([
                        'User-Agent' => self::USER_AGENT,
                        'Host' => (string) (parse_url($url, PHP_URL_HOST) ?: 'www.balajiroyalevents.com'),
                        'X-Forwarded-Proto' => 'https',
                    ])
                    ->withoutRedirecting()
                    ->get($this->requestUrl($url));
            } catch (Throwable $exception) {
                $last = $exception;
            }
        }

        return $last;
    }

    private function requestUrl(string $publicUrl): string
    {
        if (! app()->environment('production')) {
            return $publicUrl;
        }

        $path = (string) (parse_url($publicUrl, PHP_URL_PATH) ?: '/');
        $query = parse_url($publicUrl, PHP_URL_QUERY);
        $suffix = $path.(is_string($query) && $query !== '' ? '?'.$query : '');
        $laravelPath = in_array($path, ['/robots.txt', '/sitemap.xml', '/up'], true)
            || str_starts_with($path, '/api')
            || str_starts_with($path, '/admin');

        return ($laravelPath ? 'http://127.0.0.1:8000' : 'http://127.0.0.1:3002').$suffix;
    }

    /**
     * @param  array{url: string, kind: string}  $target
     * @return array{url: string, kind: string, status: int|null, ready: bool, reason: string, solution: string}
     */
    private function inspect(array $target, mixed $response, string $site): array
    {
        $url = $target['url'];

        if (! $response instanceof Response) {
            $detail = $response instanceof Throwable ? $response->getMessage() : 'The page could not be fetched.';

            return $this->result($url, $target['kind'], null, false, $detail, 'Open the URL and check that the website is running, then run the crawl again.');
        }

        $status = $response->status();
        $body = (string) $response->body();

        if ($target['kind'] === 'robots') {
            return $this->inspectRobots($url, $status, $body, $site);
        }

        if ($target['kind'] === 'sitemap') {
            return $this->inspectSitemap($url, $status, $body);
        }

        if (in_array($status, [301, 302, 303, 307, 308], true)) {
            $location = (string) $response->header('Location');

            return $this->result($url, 'page', $status, false, 'This sitemap URL redirects'.($location !== '' ? ' to '.$location : '').'.', 'Keep only the final public URL in the sitemap.');
        }

        if ($status !== 200) {
            return $this->result($url, 'page', $status, false, 'The page returned HTTP '.$status.'.', 'Fix the page so it opens with HTTP 200, then run the crawl again.');
        }

        $robots = Str::lower($this->metaContent($body, 'robots').' '.$response->header('X-Robots-Tag'));
        if (Str::contains($robots, 'noindex')) {
            return $this->result($url, 'page', $status, false, 'The page asks search engines not to index it.', 'Remove noindex if this page should appear on Google.');
        }

        $canonical = $this->canonical($body);
        if ($canonical !== '' && ! $this->sameUrl($canonical, $url)) {
            return $this->result($url, 'page', $status, false, 'The canonical URL is '.$canonical.'.', 'Point the canonical tag at this same public URL.');
        }

        if ($this->title($body) === '') {
            return $this->result($url, 'page', $status, false, 'The page has no title.', 'Add a page title in SEO settings or the page editor.');
        }

        return $this->result($url, 'page', $status, true, 'Ready for Google to crawl.', 'No website fix is needed. Google still chooses when to crawl and index.');
    }

    /**
     * @return array{url: string, kind: string, status: int|null, ready: bool, reason: string, solution: string}
     */
    private function inspectRobots(string $url, int $status, string $body, string $site): array
    {
        if ($status !== 200) {
            return $this->result($url, 'robots', $status, false, 'robots.txt returned HTTP '.$status.'.', 'Restore robots.txt so Google can read the crawl rules.');
        }

        if (! Str::contains($body, 'Sitemap: '.$site.'/sitemap.xml')) {
            return $this->result($url, 'robots', $status, false, 'robots.txt does not list the sitemap.', 'Add the sitemap line in Admin → SEO → Robots, or turn the sitemap back on.');
        }

        if (preg_match('/^Disallow:\s*\/\s*$/mi', $body) === 1) {
            return $this->result($url, 'robots', $status, false, 'robots.txt blocks the whole website.', 'Allow crawling of public pages in Admin → SEO → Robots.');
        }

        return $this->result($url, 'robots', $status, true, 'robots.txt allows public pages and lists the sitemap.', 'No website fix is needed.');
    }

    /**
     * @return array{url: string, kind: string, status: int|null, ready: bool, reason: string, solution: string}
     */
    private function inspectSitemap(string $url, int $status, string $body): array
    {
        if ($status !== 200) {
            return $this->result($url, 'sitemap', $status, false, 'sitemap.xml returned HTTP '.$status.'.', 'Turn the sitemap on in Admin → SEO → Sitemap.');
        }

        $count = preg_match_all('#<loc>#i', $body);
        if ($count < 1) {
            return $this->result($url, 'sitemap', $status, false, 'The sitemap has no page URLs.', 'Turn the sitemap on and publish the public pages.');
        }

        return $this->result($url, 'sitemap', $status, true, 'Sitemap is live with '.$count.' URLs.', 'Submit this sitemap in Google Search Console if it is not already submitted.');
    }

    /**
     * @return array{url: string, kind: string, status: int|null, ready: bool, reason: string, solution: string}
     */
    private function result(string $url, string $kind, ?int $status, bool $ready, string $reason, string $solution): array
    {
        return [
            'url' => $url,
            'kind' => $kind,
            'status' => $status,
            'ready' => $ready,
            'reason' => $reason,
            'solution' => $solution,
        ];
    }

    private function isOwnUrl(string $url, string $site): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        $siteHost = parse_url($site, PHP_URL_HOST);

        return is_string($host) && is_string($siteHost) && strcasecmp($host, $siteHost) === 0;
    }

    private function sameUrl(string $left, string $right): bool
    {
        return rtrim($left, '/') === rtrim($right, '/');
    }

    private function canonical(string $html): string
    {
        if (preg_match('/<link[^>]+rel=["\']canonical["\'][^>]*href=["\']([^"\']+)["\']/i', $html, $match) === 1) {
            return trim($match[1]);
        }

        if (preg_match('/<link[^>]+href=["\']([^"\']+)["\'][^>]*rel=["\']canonical["\']/i', $html, $match) === 1) {
            return trim($match[1]);
        }

        return '';
    }

    private function metaContent(string $html, string $name): string
    {
        if (preg_match('/<meta[^>]+name=["\']'.preg_quote($name, '/').'["\'][^>]*content=["\']([^"\']+)["\']/i', $html, $match) === 1) {
            return trim($match[1]);
        }

        if (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]*name=["\']'.preg_quote($name, '/').'["\']/i', $html, $match) === 1) {
            return trim($match[1]);
        }

        return '';
    }

    private function title(string $html): string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $match) === 1) {
            return trim(html_entity_decode(strip_tags($match[1])));
        }

        return '';
    }
}

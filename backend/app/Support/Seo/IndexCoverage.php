<?php

namespace App\Support\Seo;

/**
 * Saved Search Console snapshot plus the official next step for each URL.
 * This is not a live Google API connection and does not mark a page as indexed.
 */
final class IndexCoverage
{
    public const SNAPSHOT_DATE = '25 December 2026';

    public const INDEXED_PAGES = 45;

    public const NOT_INDEXED_PAGES = 24;

    public const PROPERTY = 'https://www.balajiroyalevents.com/';

    /**
     * @return list<array{url: string, reason: string, solution: string, action: string}>
     */
    public function findings(): array
    {
        return [
            $this->row(
                'https://www.balajiroyalevents.com/blog',
                'Indexing report of 25 December said discovered, not indexed',
                'Live URL Inspection on 28 December says this page is on Google. No extra page is needed.',
                'fixed'
            ),
            $this->row(
                'https://www.balajiroyalevents.com/gallery/dj-sound',
                'Indexing report of 25 December said discovered, not indexed',
                'Live URL Inspection on 28 December says this page is on Google. No extra page is needed.',
                'fixed'
            ),
            $this->row(
                'https://www.balajiroyalevents.com/invite',
                'Google chose a different canonical',
                'The page now points to its own canonical URL. Open Search Console, paste this URL into URL Inspection, and request indexing if Google still shows the old result.',
                'inspect'
            ),
            $this->row(
                'https://www.balajiroyalevents.com/blog/priya-ashishs-beautiful-mehndi-ceremony-in-rajasthan',
                'Old alternate canonical, last crawled 12 October 2026',
                'The page now uses its own canonical URL. Open Search Console, paste this URL into URL Inspection, and request indexing if the old reading is still shown.',
                'inspect'
            ),
            $this->row(
                'https://www.balajiroyalevents.com/contact?package=Wedding+%26+Event+Package+–+Jhunjhunu',
                'Alternate page with the correct canonical',
                'Leave it. The query link correctly points Google to /contact. It should not be indexed as a separate page.',
                'none'
            ),
            $this->row(
                'https://www.balajiroyalevents.com/contact?package=Heritage+Wedding+Package+–+Mandawa',
                'Alternate page with the correct canonical',
                'Leave it. The query link correctly points Google to /contact.',
                'none'
            ),
            $this->row(
                'https://www.balajiroyalevents.com/contact?package=Royal+Wedding+Package+(+Alsisar+)',
                'Alternate page with the correct canonical',
                'Leave it. The query link correctly points Google to /contact.',
                'none'
            ),
            $this->row(
                'https://www.balajiroyalevents.com/services?search={search_term_string}',
                'Alternate page with the correct canonical',
                'Leave it. This is the site-search template and it correctly points Google to /services.',
                'none'
            ),
            $this->row(
                'https://www.balajiroyalevents.com/services/corporate-events',
                'Not found (404), last crawled 12 December 2026',
                'Fixed. This old URL now permanently redirects to /services. Google will drop the 404 after its next crawl.',
                'fixed'
            ),
            $this->row(
                'https://www.balajiroyalevents.com/_nuxt/',
                'Not found (404)',
                'Leave it. This is a website asset folder, not a public page. Do not add it to the sitemap.',
                'none'
            ),
            $this->row(
                'https://www.balajiroyalevents.com/api',
                'Not found (404)',
                'Leave it. robots.txt already blocks /api. This is not a public page.',
                'none'
            ),
            $this->row(
                'Protected media image URLs (13 examples)',
                'Crawled, not indexed as pages',
                'Leave them. These are photos used inside pages, not pages themselves. Blocking them would also block the images on the website.',
                'none'
            ),
        ];
    }

    public function searchConsoleUrl(): string
    {
        return 'https://search.google.com/search-console/index?resource_id='.rawurlencode(self::PROPERTY);
    }

    public function inspectUrl(string $url): string
    {
        return $this->searchConsoleUrl();
    }

    /**
     * @return array{url: string, reason: string, solution: string, action: string}
     */
    private function row(string $url, string $reason, string $solution, string $action): array
    {
        return [
            'url' => $url,
            'reason' => $reason,
            'solution' => $solution,
            'action' => $action,
        ];
    }
}

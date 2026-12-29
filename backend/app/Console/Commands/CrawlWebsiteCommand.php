<?php

namespace App\Console\Commands;

use App\Support\Seo\SiteCrawler;
use Illuminate\Console\Command;

class CrawlWebsiteCommand extends Command
{
    protected $signature = 'seo:crawl-check';

    protected $description = 'Crawl this website sitemap and save which pages are ready for Google';

    public function handle(SiteCrawler $crawler): int
    {
        $report = $crawler->run();

        $this->info(sprintf(
            'Crawled %d URL(s). Ready: %d. Problems: %d.',
            count($report['pages']),
            $report['ready'],
            $report['problems'],
        ));

        return self::SUCCESS;
    }
}

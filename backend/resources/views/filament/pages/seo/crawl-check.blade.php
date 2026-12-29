<x-filament-panels::page>
    <p class="mb-4 text-sm text-gray-500">
        This tool crawls this website. It checks robots.txt, the sitemap, and every sitemap page.
        It does not make Google crawl or index a page. Google Search Console is the official place to ask Google to read the sitemap again.
    </p>

    <div class="mb-6 grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <div class="text-sm text-gray-500">Last crawl</div>
            <div class="text-lg font-semibold">{{ $report['ran_at'] ?? 'Not run yet' }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <div class="text-sm text-gray-500">Ready for Google</div>
            <div class="text-2xl font-semibold">{{ $report['ready'] ?? '—' }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <div class="text-sm text-gray-500">Need attention</div>
            <div class="text-2xl font-semibold">{{ $report['problems'] ?? '—' }}</div>
        </div>
    </div>

    <div class="mb-6 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
        <h2 class="mb-2 text-base font-semibold">Ask Google to crawl</h2>
        <ol class="m-0 list-decimal space-y-2 pl-5 text-sm text-gray-600 dark:text-gray-300">
            <li>Keep the sitemap on. Google already reads <a class="text-primary-600 underline" href="{{ rtrim($report['site'] ?? 'https://www.balajiroyalevents.com', '/') }}/sitemap.xml" target="_blank" rel="noopener noreferrer">sitemap.xml</a>.</li>
            <li>Open Search Console Sitemaps and submit <strong>sitemap.xml</strong> if it is missing or failed.</li>
            <li>For a page that is still not indexed, open URL Inspection, paste that URL, then use Request indexing. Google allows only a few requests each day.</li>
            <li>Open Index Status to see which Search Console URLs are still not indexed and the official next step.</li>
        </ol>
        <div class="mt-4 flex flex-wrap gap-3">
            <a href="{{ $this->crawler()->sitemapSubmitUrl() }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-500">
                Open Search Console Sitemaps
            </a>
            <a href="{{ $this->crawler()->inspectUrl() }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200">
                Open URL Inspection
            </a>
            <a href="{{ \App\Filament\Pages\Seo\IndexStatus::getUrl() }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200">
                Open Index Status
            </a>
        </div>
    </div>

    @if ($report)
        <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    <tr>
                        <th class="px-4 py-3 font-medium">URL</th>
                        <th class="px-4 py-3 font-medium">Result</th>
                        <th class="px-4 py-3 font-medium">What to do</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['pages'] as $page)
                        <tr class="border-t border-gray-200 dark:border-gray-700">
                            <td class="px-4 py-3 align-top break-all">
                                <a href="{{ $page['url'] }}" target="_blank" rel="noopener noreferrer" class="font-medium text-primary-600 hover:underline">
                                    {{ $page['url'] }}
                                </a>
                            </td>
                            <td class="px-4 py-3 align-top">
                                <div class="font-medium {{ $page['ready'] ? 'text-green-700' : 'text-red-700' }}">
                                    {{ $page['ready'] ? 'Ready' : 'Needs attention' }}
                                </div>
                                <div class="text-gray-600 dark:text-gray-300">{{ $page['reason'] }}</div>
                            </td>
                            <td class="px-4 py-3 align-top text-gray-600 dark:text-gray-300">{{ $page['solution'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="text-sm text-gray-500">No crawl report yet. Click Run crawl now. The website also runs this check every day if the server scheduler is on.</p>
    @endif
</x-filament-panels::page>

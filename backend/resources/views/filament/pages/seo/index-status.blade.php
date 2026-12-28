<x-filament-panels::page>
    @php($coverage = $this->coverage())

    <div class="mb-6 grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <div class="text-sm text-gray-500">Indexed in Search Console</div>
            <div class="text-2xl font-semibold">{{ \App\Support\Seo\IndexCoverage::INDEXED_PAGES }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <div class="text-sm text-gray-500">Not indexed</div>
            <div class="text-2xl font-semibold">{{ \App\Support\Seo\IndexCoverage::NOT_INDEXED_PAGES }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <div class="text-sm text-gray-500">Search Console update</div>
            <div class="text-lg font-semibold">{{ \App\Support\Seo\IndexCoverage::SNAPSHOT_DATE }}</div>
        </div>
    </div>

    <p class="mb-4 text-sm text-gray-500">
        This list comes from the signed-in Search Console property. It shows which URLs Google has not indexed and the official next step.
        Requesting inspection does not force a ranking. Google still chooses whether to index a page.
    </p>

    <div class="mb-6">
        <a href="{{ $coverage->searchConsoleUrl() }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-500">
            Open Search Console
        </a>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                <tr>
                    <th class="px-4 py-3 font-medium">URL</th>
                    <th class="px-4 py-3 font-medium">Why it is not indexed</th>
                    <th class="px-4 py-3 font-medium">What to do</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($this->getFindings() as $finding)
                    <tr class="border-t border-gray-200 dark:border-gray-700">
                        <td class="px-4 py-3 align-top break-all">
                            @if (str_starts_with($finding['url'], 'http'))
                                <a href="{{ $finding['url'] }}" target="_blank" rel="noopener noreferrer" class="font-medium text-primary-600 hover:underline">
                                    {{ $finding['url'] }}
                                </a>
                            @else
                                <span class="font-medium">{{ $finding['url'] }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 align-top text-gray-600 dark:text-gray-300">{{ $finding['reason'] }}</td>
                        <td class="px-4 py-3 align-top">
                            <p class="m-0 text-gray-600 dark:text-gray-300">{{ $finding['solution'] }}</p>
                            @if ($finding['inspect'])
                                <a href="{{ $finding['inspect'] }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-primary-600 underline">
                                    Open Search Console and inspect this URL
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament-panels::page>

<x-filament-panels::page>
    <p class="mb-4 text-sm text-gray-500">
        This checker scores titles, descriptions, and keywords already used by the website.
        It does not add a second set of public SEO tags.
    </p>

    <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                <tr>
                    <th class="px-4 py-3 font-medium">Page</th>
                    <th class="px-4 py-3 font-medium">Score</th>
                    <th class="px-4 py-3 font-medium">What to fix</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($this->getRows() as $row)
                    <tr class="border-t border-gray-200 dark:border-gray-700">
                        <td class="px-4 py-3 align-top">
                            <a href="{{ $row['url'] }}" target="_blank" rel="noopener noreferrer" class="font-medium text-primary-600 hover:underline">
                                {{ $row['label'] }}
                            </a>
                        </td>
                        <td class="px-4 py-3 align-top font-semibold">
                            {{ $row['score'] }}/100
                        </td>
                        <td class="px-4 py-3 align-top text-gray-600 dark:text-gray-300">
                            @php
                                $issues = collect($row['checks'])->where('ok', false)->pluck('detail')->all();
                            @endphp
                            {{ $issues === [] ? 'Looks good.' : implode(' ', $issues) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament-panels::page>

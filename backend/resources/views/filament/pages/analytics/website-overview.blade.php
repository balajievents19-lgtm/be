<x-filament-panels::page>
    @php($overview = $this->getOverview())

    <div class="space-y-6">
        <p class="text-sm text-gray-500">
            {{ $overview['source_label'] }}. {{ $overview['ga4_note'] }}
        </p>

        <div class="flex flex-wrap items-end gap-3">
            <label class="text-sm">
                <span class="mb-1 block text-gray-500">From</span>
                <input type="date" wire:model.live="fromDate" class="rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900">
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-gray-500">To</span>
                <input type="date" wire:model.live="toDate" class="rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900">
            </label>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Total visitors</p>
                <p class="mt-2 text-3xl font-semibold">{{ $overview['total_visitors'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Unique visitors</p>
                <p class="mt-2 text-3xl font-semibold">{{ $overview['unique_visitors'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Page views</p>
                <p class="mt-2 text-3xl font-semibold">{{ $overview['page_views'] }}</p>
            </div>
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <h2 class="mb-3 text-sm font-semibold">Most visited pages</h2>
                <table class="min-w-full text-sm">
                    <thead class="text-left text-gray-500">
                        <tr><th class="py-2">Page</th><th class="py-2">Views</th><th class="py-2">Visitors</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($overview['most_visited_pages'] as $row)
                            <tr class="border-t border-gray-100 dark:border-white/10">
                                <td class="py-2">{{ $row->path }}</td>
                                <td class="py-2">{{ $row->views }}</td>
                                <td class="py-2">{{ $row->visitors }}</td>
                            </tr>
                        @empty
                            <tr><td class="py-3 text-gray-500" colspan="3">No page views in this range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <h2 class="mb-3 text-sm font-semibold">Traffic sources</h2>
                <table class="min-w-full text-sm">
                    <thead class="text-left text-gray-500">
                        <tr><th class="py-2">Source</th><th class="py-2">Sessions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($overview['traffic_sources'] as $row)
                            <tr class="border-t border-gray-100 dark:border-white/10">
                                <td class="py-2">{{ $row->source }}</td>
                                <td class="py-2">{{ $row->sessions }}</td>
                            </tr>
                        @empty
                            <tr><td class="py-3 text-gray-500" colspan="2">No sessions in this range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <h2 class="mb-3 text-sm font-semibold">Device breakdown</h2>
                <table class="min-w-full text-sm">
                    <thead class="text-left text-gray-500">
                        <tr><th class="py-2">Device</th><th class="py-2">Sessions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($overview['devices'] as $row)
                            <tr class="border-t border-gray-100 dark:border-white/10">
                                <td class="py-2">{{ $row->device }}</td>
                                <td class="py-2">{{ $row->sessions }}</td>
                            </tr>
                        @empty
                            <tr><td class="py-3 text-gray-500" colspan="2">No device data in this range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <h2 class="mb-3 text-sm font-semibold">Daily visitor trends</h2>
                <table class="min-w-full text-sm">
                    <thead class="text-left text-gray-500">
                        <tr><th class="py-2">Day</th><th class="py-2">Visitors</th><th class="py-2">Page views</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($overview['daily_trends'] as $row)
                            <tr class="border-t border-gray-100 dark:border-white/10">
                                <td class="py-2">{{ $row->day }}</td>
                                <td class="py-2">{{ $row->visitors }}</td>
                                <td class="py-2">{{ $row->page_views }}</td>
                            </tr>
                        @empty
                            <tr><td class="py-3 text-gray-500" colspan="3">No daily trend data in this range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>

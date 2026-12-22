<x-filament-panels::page>
    <div wire:poll.10s class="space-y-6">
        <p class="text-sm text-gray-500">
            First-party anonymous analytics. Google Analytics 4 remains a separate data source and is not mixed into these figures.
            Visitors are marked offline after 60 seconds without a heartbeat.
        </p>

        @php($summary = $this->getSummary())
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Active Visitors Now</p>
                <p class="mt-2 text-3xl font-semibold">{{ $summary['active_visitors'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Unique Visitors Today</p>
                <p class="mt-2 text-3xl font-semibold">{{ $summary['unique_visitors_today'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Page Views Today</p>
                <p class="mt-2 text-3xl font-semibold">{{ $summary['page_views_today'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Average Session Duration</p>
                <p class="mt-2 text-3xl font-semibold">{{ $this->formatDuration((int) $summary['average_session_seconds']) }}</p>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-white/10">
            {{ $this->table }}
        </div>

        @php($details = $this->getSelectedSession())
        @if ($details)
            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">Visitor details</h2>
                    <x-filament::button size="sm" color="gray" wire:click="$set('selectedSessionId', null)">Close</x-filament::button>
                </div>
                <dl class="grid gap-3 text-sm md:grid-cols-2">
                    <div><dt class="text-gray-500">Anonymous Visitor ID</dt><dd class="font-medium">{{ $details['visitor_uuid'] }}</dd></div>
                    <div><dt class="text-gray-500">Status</dt><dd class="font-medium">{{ $details['online'] ? 'Online' : 'Offline' }}</dd></div>
                    <div><dt class="text-gray-500">Device / Browser / OS</dt><dd class="font-medium">{{ $details['device_type'] }} · {{ $details['browser'] }} · {{ $details['operating_system'] }}</dd></div>
                    <div><dt class="text-gray-500">Approximate Location</dt><dd class="font-medium">{{ $details['location'] }}</dd></div>
                    <div><dt class="text-gray-500">Referrer source</dt><dd class="font-medium">{{ $details['referrer_domain'] }}</dd></div>
                    <div><dt class="text-gray-500">Session duration</dt><dd class="font-medium">{{ $this->formatDuration((int) $details['duration_seconds']) }}</dd></div>
                    <div><dt class="text-gray-500">Session start</dt><dd class="font-medium">{{ optional($details['started_at'])->toDayDateTimeString() }}</dd></div>
                    <div><dt class="text-gray-500">Last active</dt><dd class="font-medium">{{ optional($details['last_activity_at'])->diffForHumans() }}</dd></div>
                </dl>

                <h3 class="mt-6 mb-2 text-sm font-semibold">Pages visited and navigation history</h3>
                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left dark:bg-white/5">
                            <tr>
                                <th class="px-3 py-2">#</th>
                                <th class="px-3 py-2">Page</th>
                                <th class="px-3 py-2">Title</th>
                                <th class="px-3 py-2">Entered</th>
                                <th class="px-3 py-2">Time spent</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($details['pages'] as $page)
                                <tr class="border-t border-gray-100 dark:border-white/10">
                                    <td class="px-3 py-2">{{ $page['sequence'] }}</td>
                                    <td class="px-3 py-2">{{ $page['path'] }}</td>
                                    <td class="px-3 py-2">{{ $page['title'] ?: '—' }}</td>
                                    <td class="px-3 py-2">{{ optional($page['entered_at'])->toDayDateTimeString() }}</td>
                                    <td class="px-3 py-2">{{ $this->formatDuration((int) $page['duration_seconds']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="px-3 py-3 text-gray-500" colspan="5">No page views recorded for this session.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>

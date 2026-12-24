<x-filament-panels::page>
    <div wire:poll.10s>
        <p class="fi-section-header-description" style="margin-bottom: 1.25rem;">
            First-party anonymous analytics. Google Analytics 4 remains a separate data source and is not mixed into these figures.
            Visitors are marked offline after 60 seconds without a heartbeat. Dates and times use Indian Standard Time (Asia/Kolkata).
        </p>

        @php($summary = $this->getSummary())
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
            <x-filament::section>
                <x-slot name="heading">Active Visitors Now</x-slot>
                <p style="font-size: 1.875rem; font-weight: 600; margin: 0;">{{ $summary['active_visitors'] }}</p>
            </x-filament::section>
            <x-filament::section>
                <x-slot name="heading">Unique Visitors Today</x-slot>
                <p style="font-size: 1.875rem; font-weight: 600; margin: 0;">{{ $summary['unique_visitors_today'] }}</p>
            </x-filament::section>
            <x-filament::section>
                <x-slot name="heading">Page Views Today</x-slot>
                <p style="font-size: 1.875rem; font-weight: 600; margin: 0;">{{ $summary['page_views_today'] }}</p>
            </x-filament::section>
            <x-filament::section>
                <x-slot name="heading">Average Session Duration</x-slot>
                <p style="font-size: 1.875rem; font-weight: 600; margin: 0;">{{ $this->formatDuration((int) $summary['average_session_seconds']) }}</p>
            </x-filament::section>
        </div>

        {{ $this->table }}

        @php($details = $this->getSelectedSession())
        @if ($details)
            <div style="margin-top: 1.5rem;">
                <x-filament::section>
                    <x-slot name="heading">Visitor details</x-slot>
                    <x-slot name="headerEnd">
                        <x-filament::button size="sm" color="gray" wire:click="$set('selectedSessionId', null)">Close</x-filament::button>
                    </x-slot>

                    <dl style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem; font-size: 0.875rem;">
                        <div><dt style="opacity:.7;">Anonymous Visitor ID</dt><dd style="font-weight:600; margin:0;">{{ $details['visitor_uuid'] }}</dd></div>
                        <div><dt style="opacity:.7;">Status</dt><dd style="font-weight:600; margin:0;">{{ $details['online'] ? 'Online' : 'Offline' }}</dd></div>
                        <div><dt style="opacity:.7;">Device / Browser / OS</dt><dd style="font-weight:600; margin:0;">{{ $details['device_type'] }} · {{ $details['browser'] }} · {{ $details['operating_system'] }}</dd></div>
                        <div><dt style="opacity:.7;">Approximate Location</dt><dd style="font-weight:600; margin:0;">{{ $details['location'] }}</dd></div>
                        <div><dt style="opacity:.7;">Referrer source</dt><dd style="font-weight:600; margin:0;">{{ $details['referrer_domain'] }}</dd></div>
                        <div><dt style="opacity:.7;">Session duration</dt><dd style="font-weight:600; margin:0;">{{ $this->formatDuration((int) $details['duration_seconds']) }}</dd></div>
                        <div><dt style="opacity:.7;">Session start</dt><dd style="font-weight:600; margin:0;">{{ \App\Support\Analytics\AnalyticsClock::format($details['started_at'] ?? null) ?: '—' }}</dd></div>
                        <div><dt style="opacity:.7;">Last active</dt><dd style="font-weight:600; margin:0;">{{ optional($details['last_activity_at'])->diffForHumans() }}</dd></div>
                    </dl>

                    <h3 style="margin: 1.25rem 0 0.5rem; font-size: 0.875rem; font-weight: 600;">Pages visited and navigation history</h3>
                    <div style="overflow-x:auto;">
                        <table style="width:100%; border-collapse: collapse; font-size: 0.875rem;">
                            <thead>
                                <tr>
                                    <th style="text-align:left; padding: 0.5rem; border-bottom: 1px solid rgba(0,0,0,.08);">#</th>
                                    <th style="text-align:left; padding: 0.5rem; border-bottom: 1px solid rgba(0,0,0,.08);">Page</th>
                                    <th style="text-align:left; padding: 0.5rem; border-bottom: 1px solid rgba(0,0,0,.08);">Title</th>
                                    <th style="text-align:left; padding: 0.5rem; border-bottom: 1px solid rgba(0,0,0,.08);">Entered</th>
                                    <th style="text-align:left; padding: 0.5rem; border-bottom: 1px solid rgba(0,0,0,.08);">Time spent</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($details['pages'] as $page)
                                    <tr>
                                        <td style="padding: 0.5rem; border-bottom: 1px solid rgba(0,0,0,.06);">{{ $page['sequence'] }}</td>
                                        <td style="padding: 0.5rem; border-bottom: 1px solid rgba(0,0,0,.06);">{{ $page['path'] }}</td>
                                        <td style="padding: 0.5rem; border-bottom: 1px solid rgba(0,0,0,.06);">{{ $page['title'] ?: '—' }}</td>
                                        <td style="padding: 0.5rem; border-bottom: 1px solid rgba(0,0,0,.06);">{{ \App\Support\Analytics\AnalyticsClock::format($page['entered_at'] ?? null) ?: '—' }}</td>
                                        <td style="padding: 0.5rem; border-bottom: 1px solid rgba(0,0,0,.06);">{{ $this->formatDuration((int) $page['duration_seconds']) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" style="padding: 0.75rem;">No page views recorded for this session.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            </div>
        @endif
    </div>
</x-filament-panels::page>

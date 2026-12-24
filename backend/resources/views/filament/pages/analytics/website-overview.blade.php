<x-filament-panels::page>
    @php($overview = $this->getOverview())

    <p class="fi-section-header-description" style="margin-bottom: 1.25rem;">
        {{ $overview['source_label'] }}. {{ $overview['ga4_note'] }}
    </p>

    <div style="display:flex; flex-wrap:wrap; gap: 0.75rem; align-items:end; margin-bottom: 1.25rem;">
        <label style="font-size: 0.875rem;">
            <span style="display:block; margin-bottom: 0.25rem; opacity:.7;">From</span>
            <input type="date" wire:model.live="fromDate" style="border:1px solid rgba(0,0,0,.15); border-radius: 0.5rem; padding: 0.4rem 0.6rem;">
        </label>
        <label style="font-size: 0.875rem;">
            <span style="display:block; margin-bottom: 0.25rem; opacity:.7;">To</span>
            <input type="date" wire:model.live="toDate" style="border:1px solid rgba(0,0,0,.15); border-radius: 0.5rem; padding: 0.4rem 0.6rem;">
        </label>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <x-filament::section>
            <x-slot name="heading">Total visitors</x-slot>
            <p style="font-size: 1.875rem; font-weight: 600; margin: 0;">{{ $overview['total_visitors'] }}</p>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">Unique visitors</x-slot>
            <p style="font-size: 1.875rem; font-weight: 600; margin: 0;">{{ $overview['unique_visitors'] }}</p>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">Page views</x-slot>
            <p style="font-size: 1.875rem; font-weight: 600; margin: 0;">{{ $overview['page_views'] }}</p>
        </x-filament::section>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
        <x-filament::section>
            <x-slot name="heading">Most visited pages</x-slot>
            <table style="width:100%; border-collapse: collapse; font-size: 0.875rem;">
                <thead>
                    <tr>
                        <th style="text-align:left; padding: 0.4rem 0;">Page</th>
                        <th style="text-align:left; padding: 0.4rem 0;">Views</th>
                        <th style="text-align:left; padding: 0.4rem 0;">Visitors</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($overview['most_visited_pages'] as $row)
                        <tr>
                            <td style="padding: 0.4rem 0; border-top: 1px solid rgba(0,0,0,.06);">{{ $row->path }}</td>
                            <td style="padding: 0.4rem 0; border-top: 1px solid rgba(0,0,0,.06);">{{ $row->views }}</td>
                            <td style="padding: 0.4rem 0; border-top: 1px solid rgba(0,0,0,.06);">{{ $row->visitors }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="padding: 0.6rem 0;">No page views in this range.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Traffic sources</x-slot>
            <table style="width:100%; border-collapse: collapse; font-size: 0.875rem;">
                <thead>
                    <tr>
                        <th style="text-align:left; padding: 0.4rem 0;">Source</th>
                        <th style="text-align:left; padding: 0.4rem 0;">Sessions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($overview['traffic_sources'] as $row)
                        <tr>
                            <td style="padding: 0.4rem 0; border-top: 1px solid rgba(0,0,0,.06);">{{ $row->source }}</td>
                            <td style="padding: 0.4rem 0; border-top: 1px solid rgba(0,0,0,.06);">{{ $row->sessions }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" style="padding: 0.6rem 0;">No sessions in this range.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Device breakdown</x-slot>
            <table style="width:100%; border-collapse: collapse; font-size: 0.875rem;">
                <thead>
                    <tr>
                        <th style="text-align:left; padding: 0.4rem 0;">Device</th>
                        <th style="text-align:left; padding: 0.4rem 0;">Sessions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($overview['devices'] as $row)
                        <tr>
                            <td style="padding: 0.4rem 0; border-top: 1px solid rgba(0,0,0,.06);">{{ $row->device }}</td>
                            <td style="padding: 0.4rem 0; border-top: 1px solid rgba(0,0,0,.06);">{{ $row->sessions }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" style="padding: 0.6rem 0;">No device data in this range.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Daily visitor trends (IST)</x-slot>
            <table style="width:100%; border-collapse: collapse; font-size: 0.875rem;">
                <thead>
                    <tr>
                        <th style="text-align:left; padding: 0.4rem 0;">Day</th>
                        <th style="text-align:left; padding: 0.4rem 0;">Visitors</th>
                        <th style="text-align:left; padding: 0.4rem 0;">Page views</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($overview['daily_trends'] as $row)
                        <tr>
                            <td style="padding: 0.4rem 0; border-top: 1px solid rgba(0,0,0,.06);">{{ $row->day }}</td>
                            <td style="padding: 0.4rem 0; border-top: 1px solid rgba(0,0,0,.06);">{{ $row->visitors }}</td>
                            <td style="padding: 0.4rem 0; border-top: 1px solid rgba(0,0,0,.06);">{{ $row->page_views }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="padding: 0.6rem 0;">No daily trend data in this range.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Hourly visitor trends (IST)</x-slot>
            <table style="width:100%; border-collapse: collapse; font-size: 0.875rem;">
                <thead>
                    <tr>
                        <th style="text-align:left; padding: 0.4rem 0;">Hour</th>
                        <th style="text-align:left; padding: 0.4rem 0;">Visitors</th>
                        <th style="text-align:left; padding: 0.4rem 0;">Page views</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($overview['hourly_trends'] as $row)
                        <tr>
                            <td style="padding: 0.4rem 0; border-top: 1px solid rgba(0,0,0,.06);">{{ $row->hour }}</td>
                            <td style="padding: 0.4rem 0; border-top: 1px solid rgba(0,0,0,.06);">{{ $row->visitors }}</td>
                            <td style="padding: 0.4rem 0; border-top: 1px solid rgba(0,0,0,.06);">{{ $row->page_views }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="padding: 0.6rem 0;">No hourly trend data in this range.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>

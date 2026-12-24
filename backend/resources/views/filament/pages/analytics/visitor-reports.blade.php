<x-filament-panels::page>
    @php($report = $this->getReport())

    <p class="fi-section-header-description" style="margin-bottom: 1.25rem;">
        First-party visitor reports. Google Analytics 4 is a separate data source and is not included in these exports. Dates use Indian Standard Time (Asia/Kolkata).
    </p>

    <div style="display:flex; flex-wrap:wrap; gap: 0.75rem; align-items:end; margin-bottom: 1.25rem;">
        <label style="font-size: 0.875rem;">
            <span style="display:block; margin-bottom: 0.25rem; opacity:.7;">Report</span>
            <select wire:model.live="reportType" style="border:1px solid rgba(0,0,0,.15); border-radius: 0.5rem; padding: 0.4rem 0.6rem;">
                <option value="daily">Daily reports</option>
                <option value="hourly">Hourly reports</option>
                <option value="weekly">Weekly reports</option>
                <option value="monthly">Monthly reports</option>
                <option value="pages">Page performance reports</option>
                <option value="devices">Device reports</option>
                <option value="referrers">Referrer reports</option>
            </select>
        </label>
        <label style="font-size: 0.875rem;">
            <span style="display:block; margin-bottom: 0.25rem; opacity:.7;">From</span>
            <input type="date" wire:model.live="fromDate" style="border:1px solid rgba(0,0,0,.15); border-radius: 0.5rem; padding: 0.4rem 0.6rem;">
        </label>
        <label style="font-size: 0.875rem;">
            <span style="display:block; margin-bottom: 0.25rem; opacity:.7;">To</span>
            <input type="date" wire:model.live="toDate" style="border:1px solid rgba(0,0,0,.15); border-radius: 0.5rem; padding: 0.4rem 0.6rem;">
        </label>
        <label style="font-size: 0.875rem;">
            <span style="display:block; margin-bottom: 0.25rem; opacity:.7;">Search</span>
            <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search report rows" style="border:1px solid rgba(0,0,0,.15); border-radius: 0.5rem; padding: 0.4rem 0.6rem;">
        </label>
        <x-filament::button wire:click="exportCsv" color="gray">Export CSV</x-filament::button>
    </div>

    <x-filament::section>
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse: collapse; font-size: 0.875rem;">
                <thead>
                    <tr>
                        @foreach ($this->csvHeaders() as $header)
                            <th style="text-align:left; padding: 0.5rem; border-bottom: 1px solid rgba(0,0,0,.08);">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['rows'] as $row)
                        <tr>
                            @foreach ($this->csvRow($row) as $cell)
                                <td style="padding: 0.5rem; border-bottom: 1px solid rgba(0,0,0,.06);">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($this->csvHeaders()) }}" style="padding: 0.75rem;">No rows for this report.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <div style="display:flex; justify-content:space-between; align-items:center; margin-top: 1rem; font-size: 0.875rem;">
        <p style="margin:0;">{{ $report['total'] }} row(s)</p>
        <div style="display:flex; align-items:center; gap: 0.5rem;">
            <x-filament::button size="sm" color="gray" wire:click="previousPage" :disabled="$this->page <= 1">Previous</x-filament::button>
            <span>Page {{ $this->page }} of {{ $report['last_page'] }}</span>
            <x-filament::button size="sm" color="gray" wire:click="nextPage" :disabled="$this->page >= $report['last_page']">Next</x-filament::button>
        </div>
    </div>
</x-filament-panels::page>

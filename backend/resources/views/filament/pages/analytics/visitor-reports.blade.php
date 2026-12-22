<x-filament-panels::page>
    @php($report = $this->getReport())

    <div class="space-y-6">
        <p class="text-sm text-gray-500">
            First-party visitor reports. Google Analytics 4 is a separate data source and is not included in these exports.
        </p>

        <div class="flex flex-wrap items-end gap-3">
            <label class="text-sm">
                <span class="mb-1 block text-gray-500">Report</span>
                <select wire:model.live="reportType" class="rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900">
                    <option value="daily">Daily reports</option>
                    <option value="weekly">Weekly reports</option>
                    <option value="monthly">Monthly reports</option>
                    <option value="pages">Page performance reports</option>
                    <option value="devices">Device reports</option>
                    <option value="referrers">Referrer reports</option>
                </select>
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-gray-500">From</span>
                <input type="date" wire:model.live="fromDate" class="rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900">
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-gray-500">To</span>
                <input type="date" wire:model.live="toDate" class="rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900">
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-gray-500">Search</span>
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search report rows" class="rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900">
            </label>
            <x-filament::button wire:click="exportCsv" color="gray">Export CSV</x-filament::button>
        </div>

        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left dark:bg-white/5">
                    <tr>
                        @foreach ($this->csvHeaders() as $header)
                            <th class="px-3 py-2">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['rows'] as $row)
                        <tr class="border-t border-gray-100 dark:border-white/10">
                            @foreach ($this->csvRow($row) as $cell)
                                <td class="px-3 py-2">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-4 text-gray-500" colspan="{{ count($this->csvHeaders()) }}">No rows for this report.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between text-sm">
            <p>{{ $report['total'] }} row(s)</p>
            <div class="flex items-center gap-2">
                <x-filament::button size="sm" color="gray" wire:click="previousPage" :disabled="$this->page <= 1">Previous</x-filament::button>
                <span>Page {{ $this->page }} of {{ $report['last_page'] }}</span>
                <x-filament::button size="sm" color="gray" wire:click="nextPage" :disabled="$this->page >= $report['last_page']">Next</x-filament::button>
            </div>
        </div>
    </div>
</x-filament-panels::page>

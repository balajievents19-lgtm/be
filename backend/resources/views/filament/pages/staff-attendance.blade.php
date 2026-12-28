<x-filament-panels::page>
    <div class="mb-4 max-w-xs">
        <label class="text-sm">Work date
            <input type="date" wire:model.live="work_date" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900">
        </label>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left">
                    <th class="p-2">Staff</th>
                    <th class="p-2">Status</th>
                    <th class="p-2">In</th>
                    <th class="p-2">Out</th>
                    <th class="p-2">Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $staffId => $row)
                    <tr class="border-t border-gray-200 dark:border-gray-700">
                        <td class="p-2">{{ $row['name'] }}</td>
                        <td class="p-2">
                            <select wire:model="rows.{{ $staffId }}.status" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                                @foreach ($this->statusOptions() as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="p-2"><input type="time" wire:model="rows.{{ $staffId }}.in_time" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900"></td>
                        <td class="p-2"><input type="time" wire:model="rows.{{ $staffId }}.out_time" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900"></td>
                        <td class="p-2"><input type="text" wire:model="rows.{{ $staffId }}.notes" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900"></td>
                    </tr>
                @empty
                    <tr><td class="p-2" colspan="5">Add active staff first.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($rows !== [])
        <button type="button" wire:click="save" class="mt-4 rounded-lg bg-primary-600 px-4 py-2 text-white">
            Save attendance
        </button>
    @endif
</x-filament-panels::page>

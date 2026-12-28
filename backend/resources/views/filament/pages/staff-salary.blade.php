<x-filament-panels::page>
    <div class="mb-4 max-w-xs">
        <label class="text-sm">Month
            <input type="month" wire:model.live="month" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900">
        </label>
    </div>

    <p class="mb-4 text-sm text-gray-500">
        Daily staff salary = present days × daily wage. Half day counts as half. Monthly staff get the fixed monthly salary; attendance is still recorded.
    </p>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left">
                    <th class="p-2">Staff</th>
                    <th class="p-2">Type</th>
                    <th class="p-2">Rate</th>
                    <th class="p-2">Days</th>
                    <th class="p-2">Due</th>
                    <th class="p-2">Paid</th>
                    <th class="p-2">Balance</th>
                    <th class="p-2"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->getRows() as $row)
                    <tr class="border-t border-gray-200 dark:border-gray-700">
                        <td class="p-2">{{ $row['name'] }}</td>
                        <td class="p-2">{{ $row['wage_type'] }}</td>
                        <td class="p-2">{{ $row['wage_amount'] }}</td>
                        <td class="p-2">{{ $row['days'] }}</td>
                        <td class="p-2">{{ $row['due'] }}</td>
                        <td class="p-2">{{ $row['paid'] }}</td>
                        <td class="p-2">{{ $row['balance'] }}</td>
                        <td class="p-2">
                            <button type="button" wire:click="startPay({{ $row['id'] }})" class="text-primary-600 underline">Pay</button>
                        </td>
                    </tr>
                @empty
                    <tr><td class="p-2" colspan="8">Add active staff first.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($payingStaffId)
        <div class="mt-6 grid max-w-xl gap-3 rounded-xl border p-4">
            <h3 class="font-semibold">Record salary payment</h3>
            <input type="number" step="0.01" wire:model="pay_amount" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900" placeholder="Amount">
            <input type="date" wire:model="pay_date" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900">
            <select wire:model="pay_method" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                @foreach ($this->methodOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <input type="text" wire:model="pay_reference" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900" placeholder="Reference (optional)">
            <button type="button" wire:click="savePay" class="rounded-lg bg-primary-600 px-4 py-2 text-white">Save payment</button>
        </div>
    @endif
</x-filament-panels::page>

<x-filament-panels::page>
    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($this->getShortcuts() as $shortcut)
            <a href="{{ $shortcut['url'] }}" class="rounded-xl border border-gray-200 p-4 text-sm font-medium text-primary-600 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">
                {{ $shortcut['label'] }}
            </a>
        @endforeach
    </div>

    <div class="mb-6 grid gap-3 md:grid-cols-4">
        <label class="text-sm">From (IST)
            <input type="date" wire:model.live="from" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900">
        </label>
        <label class="text-sm">To (IST)
            <input type="date" wire:model.live="to" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900">
        </label>
        <label class="text-sm">Customer
            <input type="text" wire:model.live.debounce.400ms="customer" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900">
        </label>
        <label class="text-sm">Event
            <input type="text" wire:model.live.debounce.400ms="event" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900">
        </label>
        <label class="text-sm">Invoice number
            <input type="text" wire:model.live.debounce.400ms="invoice_number" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900">
        </label>
        <label class="text-sm">Payment status
            <select wire:model.live="payment_status" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                <option value="">All</option>
                @foreach ($this->statusOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">Payment method
            <select wire:model.live="payment_method" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                <option value="">All</option>
                @foreach ($this->methodOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <div class="grid gap-4 md:grid-cols-4">
        @foreach ($this->getStats() as $label => $value)
            <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                <div class="text-sm text-gray-500">{{ $label }}</div>
                <div class="text-2xl font-semibold">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left">
                    <th class="p-2">Invoice</th>
                    <th class="p-2">Customer</th>
                    <th class="p-2">Event</th>
                    <th class="p-2">Total</th>
                    <th class="p-2">Received</th>
                    <th class="p-2">Pending cheque</th>
                    <th class="p-2">Balance</th>
                    <th class="p-2">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->getInvoices() as $invoice)
                    <tr class="border-t border-gray-200 dark:border-gray-700">
                        <td class="p-2">
                            <a class="text-primary-600 underline" href="{{ \App\Filament\Resources\Invoices\InvoiceResource::getUrl('view', ['record' => $invoice]) }}">{{ $invoice->number }}</a>
                        </td>
                        <td class="p-2">{{ $invoice->customer_name }}</td>
                        <td class="p-2">{{ $invoice->event_name ?: '—' }}</td>
                        <td class="p-2">{{ $invoice->grand_total }}</td>
                        <td class="p-2">{{ $invoice->settled_amount }}</td>
                        <td class="p-2">{{ $invoice->pending_cheque_amount }}</td>
                        <td class="p-2">{{ $invoice->remaining_balance }}</td>
                        <td class="p-2">{{ $invoice->payment_status?->label() }}</td>
                    </tr>
                @empty
                    <tr><td class="p-2" colspan="8">No bills match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>

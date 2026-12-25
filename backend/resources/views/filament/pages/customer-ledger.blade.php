<x-filament-panels::page>
    <label class="mb-4 block text-sm">Search customer
        <input type="text" wire:model.live.debounce.400ms="search" class="mt-1 w-full max-w-md rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900" placeholder="Name or mobile">
    </label>

    @forelse ($this->getCustomers() as $customer)
        <div class="mb-6 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <h3 class="text-lg font-semibold">{{ $customer['name'] }} · {{ $customer['mobile'] }}</h3>
            <p class="text-sm">Invoiced {{ $customer['invoiced'] }} · Settled {{ $customer['settled'] }} · Pending cheques {{ $customer['pending'] }} · Outstanding {{ $customer['outstanding'] }}</p>

            <h4 class="mt-3 font-medium">Estimates</h4>
            <ul class="text-sm">
                @foreach ($customer['estimates'] as $estimate)
                    <li><a class="underline" href="{{ $this->estimateUrl($estimate) }}">{{ $estimate->number }}</a> — {{ $estimate->grand_total }}</li>
                @endforeach
            </ul>

            <h4 class="mt-3 font-medium">Invoices</h4>
            <ul class="text-sm">
                @foreach ($customer['invoices'] as $invoice)
                    <li><a class="underline" href="{{ $this->invoiceUrl($invoice) }}">{{ $invoice->number }}</a> — {{ $invoice->payment_status?->label() }} — balance {{ $invoice->remaining_balance }}</li>
                @endforeach
            </ul>

            <h4 class="mt-3 font-medium">Payments and receipts</h4>
            <ul class="text-sm">
                @foreach ($customer['payments'] as $payment)
                    <li>
                        {{ $payment->payment_date?->format('d M Y') }}
                        · {{ $payment->method?->label() }}
                        · {{ $payment->amount }}
                        · {{ $payment->status?->label() }}
                        @if ($payment->invoice)
                            · <a class="underline" href="{{ $this->invoiceUrl($payment->invoice) }}">{{ $payment->invoice->number }}</a>
                        @endif
                        @if ($payment->receipt)
                            · <a class="underline" href="{{ route('admin.receipts.pdf', $payment->receipt) }}" target="_blank">{{ $payment->receipt->number }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @empty
        <p>No customer ledger rows match this search.</p>
    @endforelse
</x-filament-panels::page>

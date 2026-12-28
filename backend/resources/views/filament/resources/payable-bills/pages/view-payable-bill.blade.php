<x-filament-panels::page>
    @php
        /** @var \App\Models\PayableBill $bill */
        $bill = $this->getRecord()->load(['vendor', 'payments']);
    @endphp

    <div class="grid gap-4 md:grid-cols-4">
        <div class="rounded-xl border p-4"><div class="text-sm text-gray-500">Vendor</div><div class="text-xl font-semibold">{{ $bill->vendor?->name }}</div></div>
        <div class="rounded-xl border p-4"><div class="text-sm text-gray-500">Bill Amount</div><div class="text-xl font-semibold">{{ $bill->amount }}</div></div>
        <div class="rounded-xl border p-4"><div class="text-sm text-gray-500">Paid</div><div class="text-xl font-semibold">{{ $bill->paid_amount }}</div></div>
        <div class="rounded-xl border p-4"><div class="text-sm text-gray-500">Balance</div><div class="text-xl font-semibold">{{ $bill->balance }}</div></div>
    </div>

    <div class="mt-6">
        <p>{{ $bill->description ?: '—' }}</p>
        <p>Vendor bill no: {{ $bill->vendor_bill_number ?: '—' }}</p>
        <p>Status: {{ $bill->status?->label() }}</p>
    </div>

    <div class="mt-6 overflow-x-auto">
        <h3 class="mb-2 font-semibold">Payments</h3>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left">
                    <th class="p-2">Date</th>
                    <th class="p-2">Amount</th>
                    <th class="p-2">Method</th>
                    <th class="p-2">Reference</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bill->payments as $payment)
                    <tr class="border-t">
                        <td class="p-2">{{ $payment->payment_date?->format('d M Y') }}</td>
                        <td class="p-2">{{ $payment->amount }}</td>
                        <td class="p-2">{{ $payment->method?->label() }}</td>
                        <td class="p-2">{{ $payment->reference ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td class="p-2" colspan="4">No payments recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>

<x-filament-panels::page>
    @php
        /** @var \App\Models\Invoice $invoice */
        $invoice = $this->getRecord()->load(['lines', 'payments.receipt', 'payments.recorder', 'sourceEstimate', 'audits.user']);
    @endphp

    <div class="grid gap-4 md:grid-cols-4">
        <div class="rounded-xl border p-4"><div class="text-sm text-gray-500">Invoice Total</div><div class="text-xl font-semibold">{{ $invoice->grand_total }}</div></div>
        <div class="rounded-xl border p-4"><div class="text-sm text-gray-500">Settled Received</div><div class="text-xl font-semibold">{{ $invoice->settled_amount }}</div></div>
        <div class="rounded-xl border p-4"><div class="text-sm text-gray-500">Pending Cheque</div><div class="text-xl font-semibold">{{ $invoice->pending_cheque_amount }}</div></div>
        <div class="rounded-xl border p-4"><div class="text-sm text-gray-500">Remaining Balance</div><div class="text-xl font-semibold">{{ $invoice->remaining_balance }}</div></div>
    </div>

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        <div>
            <h3 class="font-semibold">Customer & event</h3>
            <p>{{ $invoice->customer_name }} · {{ $invoice->customer_mobile }}</p>
            <p>{{ $invoice->event_name ?: '—' }} · {{ $invoice->event_dates ?: '—' }}</p>
            <p>{{ $invoice->venue ?: '—' }}, {{ $invoice->city ?: '—' }}</p>
            <p>Source estimate: {{ $invoice->source_estimate_number ?: 'Direct bill' }}</p>
            <p>Status: {{ $invoice->payment_status?->label() }} · {{ $invoice->document_status?->label() }}</p>
        </div>
        <div>
            <h3 class="font-semibold">Items</h3>
            <ul class="text-sm">
                @foreach ($invoice->lines as $line)
                    <li>{{ $line->name }} — {{ $line->qty }} × {{ $line->rate }} = {{ $line->amount }}</li>
                @endforeach
            </ul>
        </div>
    </div>

    <h3 class="mt-6 font-semibold">Payment History</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left">
                    <th class="p-2">Date</th>
                    <th class="p-2">Method</th>
                    <th class="p-2">Amount</th>
                    <th class="p-2">Status</th>
                    <th class="p-2">Receipt</th>
                    <th class="p-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoice->payments as $payment)
                    <tr class="border-t">
                        <td class="p-2">{{ $payment->payment_date?->format('d M Y') }}</td>
                        <td class="p-2">{{ $payment->method?->label() }} @if($payment->kind?->value === 'reversal') (Reversal) @endif</td>
                        <td class="p-2">{{ $payment->amount }}</td>
                        <td class="p-2">{{ $payment->status?->label() }}</td>
                        <td class="p-2">
                            @if ($payment->receipt)
                                <a class="underline" href="{{ route('admin.receipts.pdf', $payment->receipt) }}" target="_blank">{{ $payment->receipt->number }}</a>
                                ·
                                <a class="underline" href="{{ route('admin.receipts.pdf', ['receipt' => $payment->receipt, 'download' => 1]) }}">Download</a>
                            @else
                                —
                            @endif
                        </td>
                        <td class="p-2 space-x-2">
                            @if ($payment->isPendingCheque())
                                @if ($payment->cheque_status?->value === 'received')
                                    <button type="button" class="underline" wire:click="markChequeDeposited({{ $payment->id }})">Mark deposited</button>
                                @endif
                                <button type="button" class="underline" wire:click="markChequeCleared({{ $payment->id }})">Mark cleared</button>
                                <button type="button" class="underline" wire:click="markChequeBounced({{ $payment->id }})">Mark bounced</button>
                            @elseif ($payment->kind?->value === 'payment' && $payment->status?->countsAsSettled())
                                <button type="button" class="underline" wire:click="reversePayment({{ $payment->id }})">Reverse</button>
                            @endif
                            @if ($payment->attachment_path)
                                <a class="underline" href="{{ route('admin.payments.attachment', $payment) }}">Proof</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="p-2" colspan="6">No payments recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h3 class="mt-6 font-semibold">Audit history</h3>
    <ul class="text-sm">
        @forelse ($invoice->audits as $audit)
            <li class="border-t py-2">
                {{ $audit->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i') }} IST
                · {{ $audit->action }}
                · {{ $audit->user?->name ?: 'System' }}
                @if ($audit->reason)
                    · {{ $audit->reason }}
                @endif
            </li>
        @empty
            <li>No billing audit entries yet.</li>
        @endforelse
    </ul>
</x-filament-panels::page>

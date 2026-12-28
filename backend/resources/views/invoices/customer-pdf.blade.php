<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $company_name }} — Invoice {{ $invoice->number }}</title>
    <style>
        @page { size: A4; margin: 18mm 14mm 18mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        .header { width: 100%; margin-bottom: 16px; border: none; }
        .header td { vertical-align: top; border: none; padding: 0; }
        .header-right { text-align: right; }
        .logo { max-width: 140px; max-height: 56px; }
        h1 { font-size: 18px; margin: 0 0 2px; color: #c45c1a; }
        .tagline { font-size: 10px; color: #555; margin-bottom: 6px; }
        .meta { width: 100%; border-collapse: collapse; margin: 12px 0; }
        .meta td { padding: 3px 6px 3px 0; vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background: #f4e6d8; border: 1px solid #d7c4ae; padding: 6px; font-size: 10px; text-align: left; }
        table.items td { border: 1px solid #e5d5c3; padding: 6px; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .totals { width: 300px; margin-left: auto; margin-top: 12px; border-collapse: collapse; }
        .totals td { padding: 4px 6px; }
        .totals .grand { font-weight: bold; font-size: 13px; border-top: 2px solid #c45c1a; }
        .notes { margin-top: 14px; }
        .footer { margin-top: 24px; font-size: 9px; color: #666; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                @if ($logo_data_uri)
                    <img src="{{ $logo_data_uri }}" alt="{{ $company_name }}" class="logo">
                @endif
                <h1>{{ $company_name }}</h1>
                @if ($tagline)<div class="tagline">{{ $tagline }}</div>@endif
                @if ($address)<div>{{ $address }}</div>@endif
                @if ($phone)<div>{{ $phone }}</div>@endif
                @if ($email)<div>{{ $email }}</div>@endif
                @if ($website)<div>{{ $website }}</div>@endif
            </td>
            <td class="header-right">
                <strong>INVOICE / BILL</strong><br>
                {{ $invoice->number }}<br>
                Invoice Date: {{ $invoice->invoice_date?->format('d M Y') }}<br>
                @if ($invoice->source_estimate_number)
                Source Estimate: {{ $invoice->source_estimate_number }}<br>
                @endif
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td>
                <strong>Customer</strong><br>
                {{ $invoice->customer_name }}<br>
                {{ $invoice->customer_mobile }}
                @if ($invoice->customer_address)<br>{{ $invoice->customer_address }}@endif
            </td>
            <td><strong>Event</strong><br>{{ $invoice->event_name ?: '—' }}<br>{{ $invoice->event_dates ?: '—' }}</td>
            <td><strong>Venue</strong><br>{{ $invoice->venue ?: '—' }}<br>{{ $invoice->city ?: '—' }}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>SN</th>
                <th>Item / Description</th>
                <th>Qty</th>
                <th>Rate</th>
                <th>Days</th>
                <th>Basis</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lines as $line)
                <tr>
                    <td>{{ $line['sn'] }}</td>
                    <td>
                        {{ $line['name'] }}
                        @if ($line['description'])
                            <br><span style="color:#555">{{ $line['description'] }}</span>
                        @endif
                    </td>
                    <td class="num">{{ $line['qty'] }}</td>
                    <td class="num">{{ $line['rate'] }}</td>
                    <td class="num">{{ $line['days'] }}</td>
                    <td>{{ $line['basis'] }}</td>
                    <td class="num">{{ $line['amount'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="num">{{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
        @if ((float) $invoice->discount_amount > 0)
            <tr><td>Discount</td><td class="num">{{ number_format((float) $invoice->discount_amount, 2) }}</td></tr>
        @endif
        @if ((float) $invoice->additional_charges > 0)
            <tr><td>Additional charges</td><td class="num">{{ number_format((float) $invoice->additional_charges, 2) }}</td></tr>
        @endif
        @if ((float) $invoice->tax_amount > 0)
            <tr>
                <td>{{ $invoice->tax_label ?: 'Tax' }} ({{ number_format((float) $invoice->tax_rate, 2) }}%)</td>
                <td class="num">{{ number_format((float) $invoice->tax_amount, 2) }}</td>
            </tr>
        @endif
        <tr class="grand"><td>Grand Total</td><td class="num">INR {{ number_format((float) $invoice->grand_total, 2) }}</td></tr>
        <tr><td>Settled payments received</td><td class="num">{{ number_format((float) $invoice->settled_amount, 2) }}</td></tr>
        <tr><td>Pending cheque clearance</td><td class="num">{{ number_format((float) $invoice->pending_cheque_amount, 2) }}</td></tr>
        <tr><td>Remaining balance</td><td class="num">{{ number_format((float) $invoice->remaining_balance, 2) }}</td></tr>
        <tr><td>Payment status</td><td class="num">{{ $invoice->payment_status?->label() }}</td></tr>
    </table>

    <div class="notes">
        @if ($invoice->payment_terms)
            <strong>Payment terms:</strong> {{ $invoice->payment_terms }}<br>
        @endif
        @if ($invoice->payment_schedule)
            <strong>Payment schedule:</strong> {{ $invoice->payment_schedule }}<br>
        @endif
        @if ($invoice->remarks)
            <strong>Remarks:</strong> {{ $invoice->remarks }}
        @endif
    </div>

    <div class="footer">This bill is generated from Balaji Royal Events records. Amounts are in Indian Rupees. Pending cheques are not treated as received money until cleared.</div>
</body>
</html>

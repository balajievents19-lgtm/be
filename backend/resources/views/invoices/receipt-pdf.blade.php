<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $company_name }} — Receipt {{ $receipt->number }}</title>
    <style>
        @page { size: A4; margin: 18mm 14mm 18mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        .header { width: 100%; margin-bottom: 16px; border: none; }
        .header td { vertical-align: top; border: none; padding: 0; }
        .header-right { text-align: right; }
        .logo { max-width: 140px; max-height: 56px; }
        h1 { font-size: 18px; margin: 0 0 2px; color: #c45c1a; }
        .meta { width: 100%; border-collapse: collapse; margin: 12px 0; }
        .meta td { padding: 4px 6px 4px 0; vertical-align: top; }
        .box { border: 1px solid #d7c4ae; padding: 10px; margin-top: 12px; }
        .footer { margin-top: 24px; font-size: 9px; color: #666; }
        .warn { margin-top: 10px; font-weight: bold; }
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
                @if ($tagline)<div>{{ $tagline }}</div>@endif
                @if ($address)<div>{{ $address }}</div>@endif
                @if ($phone)<div>{{ $phone }}</div>@endif
                @if ($email)<div>{{ $email }}</div>@endif
            </td>
            <td class="header-right">
                <strong>PAYMENT RECEIPT</strong><br>
                {{ $receipt->number }}<br>
                Receipt Date: {{ $receipt->receipt_date?->format('d M Y') }}
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td><strong>Customer</strong><br>{{ $invoice->customer_name }}<br>{{ $invoice->customer_mobile }}</td>
            <td><strong>Invoice</strong><br>{{ $invoice->number }}<br>{{ $invoice->event_name ?: '—' }}</td>
            <td><strong>Event</strong><br>{{ $invoice->event_dates ?: '—' }}<br>{{ $invoice->venue ?: '—' }}</td>
        </tr>
    </table>

    <div class="box">
        Received with thanks from the above customer the amount stated in this receipt against the referenced invoice.
        <br><br>
        <strong>Amount:</strong> INR {{ $amount }}<br>
        <strong>Amount in words:</strong> {{ $receipt->amount_in_words }}<br>
        <strong>Payment method:</strong> {{ $receipt->payment_method?->label() }}<br>
        <strong>Payment date:</strong> {{ $payment->payment_date?->format('d M Y') }}
        @if ($payment->payment_time) {{ $payment->payment_time }} @endif
        <br>
        <strong>Payment status:</strong> {{ $receipt->payment_status?->label() }}<br>
        @if ($payment->utr)<strong>UTR / Transaction ID:</strong> {{ $payment->utr }}<br>@endif
        @if ($payment->cheque_number)<strong>Cheque number:</strong> {{ $payment->cheque_number }}<br>@endif
        @if ($payment->bank_name)<strong>Bank:</strong> {{ $payment->bank_name }}<br>@endif
        <strong>Previous settled balance:</strong> INR {{ number_format((float) $receipt->previous_settled_amount, 2) }}<br>
        <strong>This payment amount:</strong> INR {{ $amount }}<br>
        <strong>New remaining balance:</strong> INR {{ number_format((float) $receipt->new_remaining_balance, 2) }}<br>
        @if ((float) $receipt->pending_cheque_amount > 0)
            <strong>Pending cheque amount:</strong> INR {{ number_format((float) $receipt->pending_cheque_amount, 2) }}<br>
        @endif
        @if ($payment->remarks)<strong>Remarks:</strong> {{ $payment->remarks }}<br>@endif
        <strong>Received by:</strong> {{ $receipt->issuer?->name ?: 'Authorized staff' }}
    </div>

    @if ($pending_cheque)
        <div class="warn">Cheque Received — Subject to Clearance</div>
        <div>This receipt acknowledges physical receipt of the cheque only. Payment is subject to successful cheque clearance.</div>
    @endif

    <div class="footer">This receipt is an official acknowledgement from {{ $company_name }}. It is not a tax invoice.</div>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $company_name }} — Room allocation {{ $allocation->allocation_reference }}</title>
    <style>
        @page { size: A4; margin: 16mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
        h1 { font-size: 18px; margin: 0 0 4px; color: #c45c1a; }
        .tagline { font-size: 10px; color: #555; margin-bottom: 8px; }
        .banner { background: #f4e6d8; border: 1px solid #d7c4ae; padding: 8px 10px; margin: 10px 0 14px; }
        .outdated { background: #fde8e8; border-color: #e3b0b0; color: #7a1f1f; }
        table.info { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.info th, table.info td { border: 1px solid #e5d5c3; padding: 6px 8px; text-align: left; vertical-align: top; }
        table.info th { width: 32%; background: #faf6f1; }
        .note { margin-top: 16px; padding: 10px; border: 1px dashed #c45c1a; }
        .footer { margin-top: 22px; font-size: 9px; color: #666; }
        .logo { max-width: 120px; max-height: 48px; }
    </style>
</head>
<body>
    @if ($logo_data_uri)
        <img src="{{ $logo_data_uri }}" alt="{{ $company_name }}" class="logo">
    @endif
    <h1>{{ $company_name }}</h1>
    @if ($tagline)
        <div class="tagline">{{ $tagline }}</div>
    @endif
    @if ($address)<div>{{ $address }}</div>@endif
    @if ($phone)<div>{{ $phone }}</div>@endif
    @if ($email)<div>{{ $email }}</div>@endif

    <div class="banner {{ $is_outdated ? 'outdated' : '' }}">
        <strong>{{ $is_outdated ? 'OUTDATED ALLOCATION NOTE' : 'ROOM ALLOCATION NOTE' }}</strong>
        — This is not a payment receipt.
        @if ($is_outdated)
            <div>A newer allocation has replaced this document. Do not issue keys from this copy.</div>
        @endif
    </div>

    <table class="info">
        <tr><th>Event</th><td>{{ $event?->name }}</td></tr>
        <tr><th>Guest name</th><td>{{ $guest?->name }}</td></tr>
        @if ($guest?->family_group_name)
            <tr><th>Family / group</th><td>{{ $guest->family_group_name }}</td></tr>
        @endif
        <tr><th>Persons allocated</th><td>{{ $allocation->total_persons }}</td></tr>
        <tr><th>Stay</th><td>
            {{ $allocation->stay_from?->format('d M Y') ?? $guest?->arrival_date?->format('d M Y') ?? $event?->arrival_date?->format('d M Y') ?? '—' }}
            to
            {{ $allocation->stay_to?->format('d M Y') ?? $guest?->departure_date?->format('d M Y') ?? $event?->departure_date?->format('d M Y') ?? '—' }}
        </td></tr>
        <tr><th>Allocation reference</th><td>{{ $allocation->allocation_reference }} (receipt v{{ $receipt->version }})</td></tr>
        <tr><th>Hotel & rooms</th><td>
            @foreach ($allocation->rooms as $line)
                {{ $line->hotel?->name }} — Room {{ $line->room?->room_number }}
                ({{ $line->persons_assigned }} {{ $line->persons_assigned === 1 ? 'person' : 'persons' }}@if($line->extra_beds), {{ $line->extra_beds }} extra bed(s)@endif)
                <br>
            @endforeach
        </td></tr>
        @if ($guest?->special_instructions)
            <tr><th>Special instructions</th><td>{{ $guest->special_instructions }}</td></tr>
        @endif
    </table>

    <div class="note">
        Please show this guest name and allocation reference at hotel reception to receive the room key.
    </div>

    <div class="footer">
        Generated for authorised event staff. Guest details are confidential.
        @if ($phone) Contact: {{ $phone }} @endif
    </div>
</body>
</html>

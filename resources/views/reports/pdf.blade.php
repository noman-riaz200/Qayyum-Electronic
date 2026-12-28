<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: "Noto Nastaliq Urdu";
            src: url("{{ $fontPath }}") format("truetype");
        }
        body { font-family: DejaVu Sans, "Noto Nastaliq Urdu", sans-serif; direction: ltr; font-size: 12px; }
        h1, h2 { text-align: center; margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #333; padding: 3px 5px; }
        .meta { text-align: center; margin-bottom: 8px; }
        .group-title { margin: 10px 0 4px; font-weight: bold; }
        .num { direction: ltr; unicode-bidi: embed; white-space: nowrap; }
    </style>
</head>
<body>
    <h1>{{ $shopName }}</h1>
    <h2>{{ $data['title'] }}</h2>
    <div class="meta">Period: <x-period-label :period="$data['period']" /></div>
    <div class="meta">Print date: <x-fmt-date :value="$printedAt" /></div>

    @if (! empty($data['customer']))
        <div>Customer: {{ $data['customer']->name }} — Khata <span class="num" dir="ltr">{{ $data['customer']->khata_number }}</span> — Father's name {{ $data['customer']->father_name }}</div>
        <div>Phone: <span class="num" dir="ltr">{{ $data['customer']->phone }}</span> — CNIC: <span class="num" dir="ltr">{{ \App\Support\Format::cnic($data['customer']->cnic) }}</span></div>
        <div>Address: {{ $data['customer']->address }}</div>
        @foreach ($data['customer']->guarantors as $guarantor)
            <div>Guarantor: {{ $guarantor->name }} — <span class="num" dir="ltr">{{ $guarantor->phone }}</span> — <span class="num" dir="ltr">{{ \App\Support\Format::cnic($guarantor->cnic) }}</span></div>
        @endforeach
    @endif

    @if (($data['title'] ?? '') === \App\Services\ReportService::reports()['upcoming'] && ! empty($data['grouped']))
        @foreach ($data['grouped'] as $date => $rows)
            <div class="group-title"><x-fmt-date :value="$date" /> — Expected {{ \App\Support\Format::money($rows->sum(fn ($row) => $row->remainingDue())) }}</div>
            <table>
                <thead>
                    <tr>
                        <th>Khata number</th>
                        <th>Customer</th>
                        <th>Item</th>
                        <th>Installment</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row->sale?->customer?->khata_number }}</td>
                            <td>{{ $row->sale?->customer?->name }}</td>
                            <td>{{ $row->sale?->item_name }}</td>
                            <td>{{ \App\Support\Format::money($row->remainingDue()) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
        <div class="meta">Total expected: {{ \App\Support\Format::money($data['expected_total']) }}</div>
    @else
        <table>
            <thead>
                <tr>
                    @foreach ($data['headings'] as $heading)
                        <th>{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($data['rows'] as $rowIndex => $row)
                    <tr>
                        @foreach ($row as $index => $cell)
                            <td>
                                @if ((in_array($index, $data['money_columns'] ?? [], true) || (in_array($rowIndex, $data['money_rows'] ?? [], true) && $index === 1)) && is_numeric($cell))
                                    {{ \App\Support\Format::money($cell) }}
                                @elseif (is_string($cell) && preg_match('/^(\d{2}-\d{2}-\d{4}|\d{5}-\d{7}-\d|\d{4}-\d{7})$/', $cell) === 1)
                                    <span class="num" dir="ltr">{{ $cell }}</span>
                                @else
                                    {{ $cell }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            @if (! empty($data['totals_row']))
                <tfoot>
                    <tr>
                        @foreach ($data['totals_row'] as $index => $cell)
                            <th>
                                @if (in_array($index, $data['money_columns'] ?? [], true) && is_numeric($cell))
                                    {{ \App\Support\Format::money($cell) }}
                                @else
                                    {{ $cell }}
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>
        @if (! empty($data['daily']))
            <div class="group-title">Daily collection</div>
            <table>
                <thead><tr><th>Date</th><th>Total</th></tr></thead>
                <tbody>
                    @foreach ($data['daily'] as $day)
                        <tr>
                            <td><x-fmt-date :value="$day['date']" /></td>
                            <td>{{ \App\Support\Format::money($day['total']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="meta">Grand total: {{ \App\Support\Format::money($data['grand_total']) }}</div>
        @endif
    @endif
</body>
</html>

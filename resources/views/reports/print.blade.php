<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $data['title'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}">
    <style>
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #333; padding: 4px 6px; }
        .ledger-page { max-width: 190mm; margin: 0 auto; }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ route('reports.show', array_merge(['report' => $report], $period->query(), request()->only(['days', 'customer_id']))) }}">Back</a>
    </div>
    <div class="{{ $report === 'customer' ? 'ledger-page' : '' }}">
        <div class="header">
            <h1>{{ $shopName }}</h1>
            <h2>{{ $data['title'] }}</h2>
            <div>Period: <x-period-label :period="$period" /></div>
            <div>Print date: <x-fmt-date :value="$printedAt" /></div>
        </div>
        @include('reports._body', ['data' => $data, 'report' => $report])
    </div>
</body>
</html>

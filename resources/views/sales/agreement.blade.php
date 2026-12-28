<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Agreement — {{ $sale->customer->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}">
</head>
<body>
    <div class="no-print toolbar">
        <button onclick="window.print()">Print</button>
        <a href="{{ route('sales.agreement.pdf', $sale) }}">Download PDF</a>
        <a href="{{ route('settings.edit') }}">Edit terms</a>
        <a href="{{ route('sales.show', $sale) }}">Back</a>
    </div>

    @include('sales._agreement_body')
</body>
</html>

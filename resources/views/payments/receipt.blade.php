<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $payment->receipt_number }}</title>
    <link rel="stylesheet" href="{{ asset('css/receipt.css') }}">
</head>
<body>
    <div class="no-print toolbar">
        <button onclick="window.print()">Print</button>
        <a href="{{ route('payments.receipt.pdf', $payment) }}">Download PDF</a>
        <a href="{{ route('sales.show', $payment->sale) }}">Sale</a>
        <a href="{{ route('customers.show', $payment->customer) }}">Account</a>
    </div>
    @include('payments._receipt_body')
</body>
</html>

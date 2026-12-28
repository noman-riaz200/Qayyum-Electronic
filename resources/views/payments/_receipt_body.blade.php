<div class="receipt">
    <div class="center">
        <strong>{{ $shopName }}</strong><br>
        Phone: <span class="num" dir="ltr">{{ $shopWhatsapp }}</span>
    </div>
    <hr>
    <div>Receipt number: <span class="num" dir="ltr">{{ $payment->receipt_number }}</span></div>
    <div>Date: <x-fmt-date :value="$payment->payment_date" /></div>
    <div>Customer: {{ $payment->customer->name }}</div>
    <div>Khata number: <span class="num" dir="ltr">{{ $payment->customer->khata_number }}</span></div>
    <div>Item: {{ $payment->sale->item_name }}</div>
    <div>Amount: {{ \App\Support\Format::money($payment->amount_paid) }}</div>
    <div>Payment Method: {{ $payment->paymentMethodLabel() }}</div>
    @if ($payment->transaction_id)
        <div>Transaction ID / Reference Number: <span class="num" dir="ltr">{{ $payment->transaction_id }}</span></div>
    @endif
    <div>In words: {{ \App\Support\EnglishNumber::rupees((int) $payment->amount_paid) }}</div>
    <div>Remaining amount: {{ \App\Support\Format::money($payment->balance_after) }}</div>
    <div>
        Next installment:
        @if ($nextInstallment)
            {{ \App\Support\Format::money($nextInstallment->remainingDue()) }}
            — <x-fmt-date :value="$nextInstallment->due_date" />
        @else
            —
        @endif
    </div>
    <div class="sign">Shopkeeper signature: ____________________</div>
</div>

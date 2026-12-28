<div class="table-responsive">
    <table class="table table-striped table-hover">
        <thead>
            <tr>
                <th>Date</th>
                <th>Receipt</th>
                @if ($showSale)
                    <th>Customer</th>
                    <th>Item</th>
                @endif
                <th>Amount</th>
                <th>Type</th>
                <th>Payment Method</th>
                <th>Transaction ID / Reference Number</th>
                <th>Balance</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payments as $payment)
                <tr class="{{ $payment->isReversed() ? 'text-decoration-line-through text-muted' : '' }}">
                    <td><x-fmt-date :value="$payment->payment_date" /></td>
                    <td><a href="{{ route('payments.receipt', $payment) }}" class="num" dir="ltr">{{ $payment->receipt_number }}</a></td>
                    @if ($showSale)
                        <td class="wrap">{{ $payment->customer?->name }}</td>
                        <td class="wrap">{{ $payment->sale?->item_name }}</td>
                    @endif
                    <td>{{ \App\Support\Format::money($payment->amount_paid) }}</td>
                    <td>
                        <x-status-badge :status="$payment->payment_type" />
                        @if ($payment->isReversed())
                            <div class="small wrap">Reversed: {{ $payment->reversal_reason }}</div>
                        @endif
                    </td>
                    <td>{{ $payment->paymentMethodLabel() }}</td>
                    <td class="num" dir="ltr">{{ $payment->transaction_id ?: '—' }}</td>
                    <td>{{ \App\Support\Format::money($payment->balance_after) }}</td>
                    <td>
                        @if (! $payment->isReversed() && $payment->payment_type !== 'reversal')
                            <form method="POST" action="{{ route('payments.reverse', $payment) }}" class="reverse-form" data-confirm="Reverse this payment?">
                                @csrf
                                <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason" required>
                                <button class="btn btn-sm btn-outline-danger" type="submit">Reverse</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $showSale ? 10 : 8 }}" class="empty-state">No payments.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

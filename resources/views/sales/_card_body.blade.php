<div class="agreement">
    <div class="header">
        <h1>{{ $shopName }}</h1>
        @if ($shopWhatsapp)
            <div>
                Phone No:
                <a
                    href="{{ $shopWhatsappUrl }}"
                    target="_blank"
                    rel="noopener"
                    class="num"
                    dir="ltr"
                >{{ $shopWhatsapp }}</a>
            </div>
        @else
            <div>Phone: <span class="num" dir="ltr">{{ $shopPhones }}</span></div>
        @endif
        <h2>Installment card</h2>
    </div>
    <table class="info">
        <tr>
            <td>Customer: {{ $sale->customer->name }}</td>
            <td>Khata number: <span class="num" dir="ltr">{{ $sale->customer->khata_number }}</span></td>
        </tr>
        <tr>
            <td>Item: {{ $sale->item_name }}</td>
            <td>Installment: {{ \App\Support\Format::money($sale->installment_amount) }}</td>
        </tr>
    </table>
    <table class="info installment-table">
        <tr>
            <td><strong>Number</strong></td>
            <td><strong>Date</strong></td>
            <td><strong>Amount</strong></td>
            <td><strong>Date of Pay</strong></td>
            <td><strong>Receipt Number</strong></td>
            <td><strong>Payment Amount</strong></td>
            <td><strong>Status</strong></td>
        </tr>
        @if ($advancePayments->isNotEmpty())
            <tr class="installment-advance">
                <td>Advance</td>
                <td><x-fmt-date :value="$sale->sale_date" /></td>
                <td>{{ \App\Support\Format::money($sale->advance_amount) }}</td>
                <td>
                    @foreach ($advancePayments as $payment)
                        <span class="num" dir="ltr">{{ \App\Support\Format::date($payment->payment_date) }}</span>@unless($loop->last)<br>@endunless
                    @endforeach
                </td>
                <td>
                    @foreach ($advancePayments as $payment)
                        <span class="num" dir="ltr">{{ $payment->receipt_number }}</span>@unless($loop->last)<br>@endunless
                    @endforeach
                </td>
                <td>
                    @foreach ($advancePayments as $payment)
                        {{ \App\Support\Format::money($payment->amount_paid) }}@unless($loop->last)<br>@endunless
                    @endforeach
                </td>
                <td>Paid</td>
            </tr>
        @endif
        @foreach ($sale->installmentSchedules as $row)
            <tr>
                <td>{{ $row->installment_number }}</td>
                <td><x-fmt-date :value="$row->due_date" /></td>
                <td>{{ \App\Support\Format::money($row->amount_due) }}</td>
                <td>
                    @forelse ($paymentAllocations[$row->id] ?? [] as $allocation)
                        <span class="num" dir="ltr">{{ \App\Support\Format::date($allocation['date']) }}</span>@unless($loop->last)<br>@endunless
                    @empty
                        —
                    @endforelse
                </td>
                <td>
                    @forelse ($paymentAllocations[$row->id] ?? [] as $allocation)
                        <span class="num" dir="ltr">{{ $allocation['receipt_number'] }}</span>@unless($loop->last)<br>@endunless
                    @empty
                        —
                    @endforelse
                </td>
                <td>
                    @forelse ($paymentAllocations[$row->id] ?? [] as $allocation)
                        {{ \App\Support\Format::money($allocation['amount']) }}@unless($loop->last)<br>@endunless
                    @empty
                        —
                    @endforelse
                </td>
                <td>
                    @if ($row->status === 'paid') Paid
                    @elseif ($row->status === 'partial') Partial
                    @else <span class="schedule-pending">Pending</span>
                    @endif
                </td>
            </tr>
        @endforeach
        <tr class="installment-totals">
            <td></td>
            <td></td>
            <td>{{ \App\Support\Format::money($installmentTotals['amount']) }}</td>
            <td></td>
            <td></td>
            <td>{{ \App\Support\Format::money($installmentTotals['payment_amount']) }}</td>
            <td></td>
        </tr>
    </table>
</div>

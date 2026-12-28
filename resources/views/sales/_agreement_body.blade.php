<div class="agreement">
    <div class="header">
        <h1>{{ $shopName }}</h1>
        <div>{{ $shopAddress }}</div>
        <div>Phone: <span class="num" dir="ltr">{{ $shopPhones }}</span></div>
        <h2>Sale agreement / guarantee</h2>
    </div>

    <h3>Buyer details</h3>
    <table class="info">
        <tr>
            <td>Khata number: <span class="num" dir="ltr">{{ $sale->customer->khata_number }}</span></td>
            <td>Name: {{ $sale->customer->name }}</td>
        </tr>
        <tr>
            <td>Father's name: {{ $sale->customer->father_name ?: '—' }}</td>
            <td>CNIC: <span class="num" dir="ltr">{{ \App\Support\Format::cnic($sale->customer->cnic) }}</span></td>
        </tr>
        <tr>
            <td>Phone: <span class="num" dir="ltr">{{ $sale->customer->phone }}</span></td>
            <td>Occupation: {{ $sale->customer->occupation ?: '—' }}</td>
        </tr>
        <tr>
            <td colspan="2">Address: {{ $sale->customer->address ?: '—' }}</td>
        </tr>
        <tr>
            <td colspan="2">Work address: {{ $sale->customer->shop_or_work_address ?: '—' }}</td>
        </tr>
    </table>

    <h3>Item and installment details</h3>
    <table class="info">
        <tr>
            <td>Item: {{ $sale->item_name }}</td>
            <td>Engine / chassis: <span class="num" dir="ltr">{{ $sale->engine_chassis_number ?: '—' }}</span></td>
        </tr>
        <tr>
            <td>Total amount: {{ \App\Support\Format::money($sale->total_amount) }}</td>
            <td>Advance: {{ \App\Support\Format::money($sale->advance_amount) }}</td>
        </tr>
        <tr>
            <td>Remaining amount: {{ \App\Support\Format::money($sale->total_amount - $sale->advance_amount) }}</td>
            <td>Installment: {{ \App\Support\Format::money($sale->installment_amount) }}</td>
        </tr>
        <tr>
            <td>Number of installments: {{ $sale->number_of_installments }}</td>
            <td>First installment: <x-fmt-date :value="$sale->first_due_date" /></td>
        </tr>
        <tr>
            <td>Sale date: <x-fmt-date :value="$sale->sale_date" /></td>
            <td>Late penalty: {{ $sale->late_penalty_percent }}%</td>
        </tr>
    </table>

    <h3>Guarantor details</h3>
    <table class="info">
        <tr>
            <td>Name: {{ $sale->guarantor?->name ?: '—' }}</td>
            <td>Father's name: {{ $sale->guarantor?->father_name ?: '—' }}</td>
        </tr>
        <tr>
            <td>CNIC: <span class="num" dir="ltr">{{ \App\Support\Format::cnic($sale->guarantor?->cnic) }}</span></td>
            <td>Phone: <span class="num" dir="ltr">{{ $sale->guarantor?->phone ?: '—' }}</span></td>
        </tr>
        <tr>
            <td>Occupation: {{ $sale->guarantor?->occupation ?: '—' }}</td>
            <td>Work address: {{ $sale->guarantor?->work_address ?: '—' }}</td>
        </tr>
        <tr>
            <td colspan="2">Address: {{ $sale->guarantor?->address ?: '—' }}</td>
        </tr>
    </table>

    <h3>Terms</h3>
    <div class="terms">{!! nl2br(e($terms)) !!}</div>
    <p class="terms-note">These terms are a sample. The shop owner should read and edit them. The late penalty for this sale is {{ $sale->late_penalty_percent }} percent.</p>

    <div class="signs">
        <div class="sign-box">
            <div>Buyer signature</div>
            <div class="thumb">Thumb</div>
        </div>
        <div class="sign-box">
            <div>Guarantor signature</div>
            <div class="thumb">Thumb</div>
        </div>
        <div class="sign-box">
            <div>Shopkeeper signature</div>
            <div class="thumb">Thumb</div>
        </div>
    </div>

    <div class="witness">
        <div>Witness 1: Name ____________________ Signature ____________________</div>
        <div>Witness 2: Name ____________________ Signature ____________________</div>
    </div>
</div>

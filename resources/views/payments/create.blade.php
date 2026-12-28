<x-layouts.app title="Collect Payment">
    <x-page-header title="Collect Payment" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Collect Payment']]">
        <x-slot:actions>
            <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">All payments</a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('payments.create') }}" class="page-card mb-4">
        <h2 class="section-title">Select customer and sale</h2>
        <div class="row align-items-end">
            <div class="col-md-6 mb-3">
                <label class="form-label" for="customer_id">Customer</label>
                <select name="customer_id" id="customer_id" class="form-select" onchange="this.form.submit()">
                    <option value="">Select a customer</option>
                    @foreach ($customers as $row)
                        <option value="{{ $row->id }}" @selected($customer?->id === $row->id)>
                            {{ $row->khata_number }} — {{ $row->name }} — {{ $row->phone }}
                        </option>
                    @endforeach
                </select>
            </div>
            @if ($activeSales->count() > 1)
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="sale_id_pick">Sale</label>
                    <select name="sale_id" id="sale_id_pick" class="form-select" onchange="this.form.submit()">
                        @foreach ($activeSales as $row)
                            <option value="{{ $row->id }}" @selected($sale?->id === $row->id)>
                                {{ $row->item_name }} — Balance {{ \App\Support\Format::money($row->remaining_amount) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </form>

    @if ($sale)
        @php
            $overdueAmount = (int) $overdue->sum(fn ($row) => $row->remainingDue());
        @endphp
        <div class="page-card mb-4">
            <h2 class="section-title">Payment summary</h2>
            <div class="pay-highlight mb-3">
                <div class="pay-box">
                    Customer name
                    <strong>{{ $sale->customer?->name ?: $customer?->name }}</strong>
                </div>
                <div class="pay-box">
                    Item name
                    <strong>{{ $sale->item_name }}</strong>
                </div>
                <div class="pay-box danger">
                    Remaining amount
                    <strong>{{ \App\Support\Format::money($sale->remaining_amount) }}</strong>
                </div>
                <div class="pay-box">
                    Next installment
                    <strong>
                        @if ($nextInstallment)
                            {{ \App\Support\Format::money($nextInstallment->remainingDue()) }}
                        @else
                            —
                        @endif
                    </strong>
                </div>
                <div class="pay-box">
                    Due date
                    <strong>
                        @if ($nextInstallment)
                            <x-fmt-date :value="$nextInstallment->due_date" />
                        @else
                            —
                        @endif
                    </strong>
                </div>
                <div class="pay-box {{ $overdueAmount > 0 ? 'danger' : 'success' }}">
                    Overdue amount
                    <strong>{{ \App\Support\Format::money($overdueAmount) }}</strong>
                </div>
                <div class="pay-box">
                    Next receipt
                    <strong class="num" dir="ltr">{{ $nextReceipt }}</strong>
                </div>
                <div class="pay-box">
                    Suggested penalty
                    <strong>{{ \App\Support\Format::money($suggestedPenalty) }}</strong>
                    <div class="form-text">This is not added to the balance automatically</div>
                </div>
            </div>

            @if ($overdue->isNotEmpty())
                <div class="alert alert-danger mb-0">
                    <strong>Overdue installments:</strong>
                    <ul class="mb-0">
                        @foreach ($overdue as $row)
                            <li>
                                Installment {{ $row->installment_number }} —
                                <x-fmt-date :value="$row->due_date" /> —
                                Remaining {{ \App\Support\Format::money($row->remainingDue()) }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('payments.store') }}">
            @csrf
            <input type="hidden" name="sale_id" value="{{ $sale->id }}">

            <x-form-section title="Amount received">
                <div class="row">
                    <div class="col-md-6">
                        <x-form.input name="payment_date" label="Payment date" type="date" :value="old('payment_date', now()->toDateString())" required />
                    </div>
                    <div class="col-md-6">
                        <x-form.input name="amount_paid" label="Amount received" type="number" min="1" step="1" :value="old('amount_paid', $defaultAmount)" required />
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="payment_method">Payment Method <span class="required-mark">*</span></label>
                        <select name="payment_method" id="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
                            <option value="">Select a payment method</option>
                            @foreach ($paymentMethods as $value => $label)
                                <option value="{{ $value }}" @selected(old('payment_method', 'cash') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('payment_method') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="payment_type">Type <span class="required-mark">*</span></label>
                        <select name="payment_type" id="payment_type" class="form-select @error('payment_type') is-invalid @enderror" required>
                            <option value="installment" @selected(old('payment_type', 'installment') === 'installment')>Installment</option>
                            <option value="penalty" @selected(old('payment_type') === 'penalty')>Penalty</option>
                            <option value="other" @selected(old('payment_type') === 'other')>Other</option>
                        </select>
                        @error('payment_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <x-form.input
                            name="transaction_id"
                            label="Transaction ID / Reference Number"
                            :value="old('transaction_id')"
                            placeholder="Enter transaction ID or reference number"
                        />
                    </div>
                    <div class="col-12">
                        <x-form.textarea name="notes" label="Notes" />
                    </div>
                </div>

                @if ($suggestedPenalty > 0)
                    <button type="button" class="btn btn-outline-danger mb-3" onclick="document.getElementById('payment_type').value='penalty'; document.getElementById('amount_paid').value='{{ $suggestedPenalty }}';">
                        Fill suggested penalty
                    </button>
                @endif
            </x-form-section>

            <div class="form-actions">
                <button type="submit" class="btn btn-shop">Save payment</button>
                <a href="{{ route('sales.show', $sale) }}" class="btn btn-outline-secondary">Back</a>
            </div>
        </form>
    @elseif ($customer)
        <div class="alert alert-warning">This customer has no active sale.</div>
    @endif

    <script>
        const paymentMethod = document.getElementById('payment_method');
        const transactionId = document.getElementById('transaction_id');

        function updateTransactionRequirement() {
            const requiresReference = paymentMethod?.value
                && !['cash', 'other'].includes(paymentMethod.value);
            transactionId?.toggleAttribute('required', Boolean(requiresReference));
        }

        paymentMethod?.addEventListener('change', updateTransactionRequirement);
        updateTransactionRequirement();
    </script>
</x-layouts.app>

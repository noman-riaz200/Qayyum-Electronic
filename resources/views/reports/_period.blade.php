<form method="GET" action="{{ $action }}" class="page-card mb-4 no-print">
    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach (\App\Support\ReportPeriod::presets() as $key => $label)
            <a class="btn btn-sm {{ $period->preset === $key ? 'btn-shop' : 'btn-outline-secondary' }}"
               href="{{ $action }}?{{ http_build_query(array_merge(request()->only(['days', 'customer_id']), ['preset' => $key])) }}">
                {{ $label }}
            </a>
        @endforeach
    </div>
    <div class="row align-items-end">
        <input type="hidden" name="preset" value="custom">
        @if (! empty($showCustomer))
            <div class="col-md-4 mb-3">
                <label class="form-label" for="customer_id">Customer</label>
                <select name="customer_id" id="customer_id" class="form-select">
                    <option value="">Select a customer</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(($filters['customer_id'] ?? 0) === $customer->id)>
                            {{ $customer->khata_number }} — {{ $customer->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
        @if (! empty($showDays))
            <div class="col-md-3 mb-3">
                <label class="form-label" for="days">Last payment</label>
                <select name="days" id="days" class="form-select">
                    <option value="0">All</option>
                    <option value="30" @selected(($filters['days'] ?? 0) === 30)>More than 30 days</option>
                    <option value="60" @selected(($filters['days'] ?? 0) === 60)>More than 60 days</option>
                    <option value="90" @selected(($filters['days'] ?? 0) === 90)>More than 90 days</option>
                </select>
            </div>
        @endif
        <div class="col-md-3 mb-3">
            <label class="form-label" for="from">From date</label>
            <input type="date" name="from" id="from" class="form-control" value="{{ $period->fromDate() }}">
        </div>
        <div class="col-md-3 mb-3">
            <label class="form-label" for="to">To date</label>
            <input type="date" name="to" id="to" class="form-control" value="{{ $period->toDate() }}">
        </div>
        <div class="col-md-2 mb-3">
            <button class="btn btn-shop" type="submit">Show</button>
        </div>
    </div>
</form>

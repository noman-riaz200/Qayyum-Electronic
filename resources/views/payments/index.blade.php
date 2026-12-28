<x-layouts.app title="All payments">
    <x-page-header title="All payments" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Collect Payment', 'url' => route('payments.create')], ['label' => 'All payments']]">
        <x-slot:actions>
            <a href="{{ route('payments.create') }}" class="btn btn-success"><x-icon name="payment" />Collect Payment</a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="page-card mb-4">
        <div class="row align-items-end">
            <div class="col-md-4">
                <x-form.input name="from" label="From date" type="date" :value="$from" />
            </div>
            <div class="col-md-4">
                <x-form.input name="to" label="To date" type="date" :value="$to" />
            </div>
            <div class="col-md-4 mb-3">
                <button class="btn btn-shop" type="submit">Show</button>
            </div>
        </div>
    </form>

    <div class="page-card">
        @include('payments._table', ['payments' => $payments, 'showSale' => true])
        <div class="mt-3">{{ $payments->links() }}</div>
        <div class="mt-3 fs-5"><strong>Total collected in this period:</strong> {{ \App\Support\Format::money($total) }}</div>
    </div>
</x-layouts.app>

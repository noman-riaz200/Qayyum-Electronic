<x-layouts.app :title="$title">
    <x-page-header :title="$title" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => $title]]" />
    <div class="page-card">
        @if ($customer)
            <p>Customer: {{ $customer->name }} — Khata <span class="num" dir="ltr">{{ $customer->khata_number }}</span></p>
        @endif
        <p class="mb-3">This section will be built in a later step.</p>
        @if ($customer)
            <a href="{{ route('customers.show', $customer) }}" class="btn btn-shop">Back to account</a>
        @else
            <a href="{{ route('customers.index') }}" class="btn btn-shop">Customer list</a>
        @endif
    </div>
</x-layouts.app>

<x-layouts.app title="New guarantor">
    <x-page-header title="New guarantor — {{ $customer->name }}" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Customers', 'url' => route('customers.index')], ['label' => $customer->name, 'url' => route('customers.show', $customer)], ['label' => 'New guarantor']]" />

    <form method="POST" action="{{ route('customers.guarantors.store', $customer) }}">
        @csrf
        <x-form-section title="Guarantor information">
            @include('guarantors._fields')
        </x-form-section>
        <div class="form-actions">
            <button type="submit" class="btn btn-shop">Save</button>
            <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-secondary">Back</a>
        </div>
    </form>
</x-layouts.app>

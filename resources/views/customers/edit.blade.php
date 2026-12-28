<x-layouts.app title="Edit customer">
    <x-page-header title="Edit customer" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Customers', 'url' => route('customers.index')], ['label' => $customer->name, 'url' => route('customers.show', $customer)], ['label' => 'Edit']]" />

    <form method="POST" action="{{ route('customers.update', $customer) }}">
        @csrf
        @method('PUT')

        @include('customers._fields', ['customer' => $customer])

        <div class="form-actions">
            <button type="submit" class="btn btn-shop">Save changes</button>
            <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-secondary">Back</a>
        </div>
    </form>
</x-layouts.app>

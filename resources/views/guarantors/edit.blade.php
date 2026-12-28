<x-layouts.app title="Edit guarantor">
    <x-page-header title="Edit guarantor" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Customers', 'url' => route('customers.index')], ['label' => 'Edit guarantor']]" />

    <form method="POST" action="{{ route('guarantors.update', $guarantor) }}">
        @csrf
        @method('PUT')
        <x-form-section title="Guarantor information">
            @include('guarantors._fields', ['guarantor' => $guarantor])
        </x-form-section>
        <div class="form-actions">
            <button type="submit" class="btn btn-shop">Save changes</button>
            @if ($guarantor->customers->first())
                <a href="{{ route('customers.show', $guarantor->customers->first()) }}" class="btn btn-outline-secondary">Back</a>
            @endif
        </div>
    </form>
</x-layouts.app>

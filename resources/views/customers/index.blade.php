<x-layouts.app title="Customers">
    <x-page-header title="Customers" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Customers']]">
        <x-slot:actions>
            <a href="{{ route('customers.create') }}" class="btn btn-shop"><x-icon name="sale" />New customer</a>
        </x-slot:actions>
    </x-page-header>

    <div class="page-card">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Khata number</th>
                        <th>Name</th>
                        <th>Father's name</th>
                        <th>Phone</th>
                        <th>CNIC</th>
                        <th>Total balance</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td class="num" dir="ltr">{{ $customer->khata_number }}</td>
                            <td class="wrap">{{ $customer->name }}</td>
                            <td class="wrap">{{ $customer->father_name ?: '—' }}</td>
                            <td class="num" dir="ltr">{{ $customer->phone }}</td>
                            <td class="num" dir="ltr">{{ \App\Support\Format::cnic($customer->cnic) }}</td>
                            <td>
                                <x-balance-badge :amount="$customer->outstanding_balance ?? 0" />
                            </td>
                            <td>
                                <a href="{{ route('customers.show', $customer) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-state">No customers yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $customers->links() }}
        </div>
    </div>
</x-layouts.app>

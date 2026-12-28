<x-layouts.app title="Search">
    <x-page-header title="Search results" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Search']]" />

    <form method="GET" action="{{ route('search.index') }}" class="page-card mb-4">
        <div class="row align-items-end">
            <div class="col-md-4 mb-3">
                <label class="form-label" for="q">Search</label>
                <input type="text" name="q" id="q" class="form-control" value="{{ $query }}" placeholder="Name, khata, phone or CNIC">
            </div>
            <div class="col-md-2 mb-3">
                <label class="form-label" for="balance">Balance</label>
                <select name="balance" id="balance" class="form-select">
                    <option value="">All</option>
                    <option value="yes" @selected(($filters['balance'] ?? '') === 'yes')>Has balance</option>
                    <option value="no" @selected(($filters['balance'] ?? '') === 'no')>No balance</option>
                </select>
            </div>
            <div class="col-md-2 mb-3">
                <label class="form-label" for="sales">Sales</label>
                <select name="sales" id="sales" class="form-select">
                    <option value="">All</option>
                    <option value="active" @selected(($filters['sales'] ?? '') === 'active')>Active</option>
                    <option value="completed" @selected(($filters['sales'] ?? '') === 'completed')>Completed</option>
                </select>
            </div>
            <div class="col-md-2 mb-3">
                <label class="form-label" for="from">Last purchase from</label>
                <input type="date" name="from" id="from" class="form-control" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="col-md-2 mb-3">
                <label class="form-label" for="to">Last purchase to</label>
                <input type="date" name="to" id="to" class="form-control" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="col-12">
                <button class="btn btn-shop" type="submit">Show</button>
            </div>
        </div>
    </form>

    <div class="page-card">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Khata number</th>
                        <th>Name</th>
                        <th>Father's name</th>
                        <th>Phone</th>
                        <th>Balance</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($results ?? [] as $row)
                        @php $customer = $row['customer']; @endphp
                        <tr>
                            <td class="num" dir="ltr">{{ $customer->khata_number }}</td>
                            <td class="wrap">
                                <a href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a>
                                @if ($row['via_guarantor'])
                                    <div class="small text-muted">Guarantor for {{ $customer->name }} — {{ $row['guarantor_name'] }}</div>
                                @endif
                            </td>
                            <td class="wrap">{{ $customer->father_name ?: '—' }}</td>
                            <td class="num" dir="ltr">{{ $customer->phone }}</td>
                            <td><x-balance-badge :amount="$customer->outstanding_balance ?? 0" /></td>
                            <td><a href="{{ route('customers.show', $customer) }}" class="btn btn-sm btn-outline-secondary">View</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state">No results found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($results)
            <div class="mt-3">{{ $results->links() }}</div>
        @endif
    </div>
</x-layouts.app>

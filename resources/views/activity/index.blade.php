<x-layouts.app title="Activity log">
    <x-page-header title="Activity log" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Settings', 'url' => route('settings.edit')], ['label' => 'Activity log']]" />

    <form method="GET" action="{{ route('activity.index') }}" class="page-card mb-4">
        <div class="row align-items-end">
            <div class="col-md-4 mb-3">
                <label class="form-label" for="from">From</label>
                <input type="date" name="from" id="from" class="form-control" value="{{ $from }}">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label" for="to">To</label>
                <input type="date" name="to" id="to" class="form-control" value="{{ $to }}">
            </div>
            <div class="col-md-4 mb-3">
                <button type="submit" class="btn btn-shop">Show</button>
            </div>
        </div>
    </form>

    <div class="page-card">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="num" dir="ltr">{{ $log->created_at?->format('d-m-Y H:i') }}</td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td>{{ $log->label() }}</td>
                            <td class="wrap">{{ $log->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">No activity in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $logs->links() }}</div>
    </div>
</x-layouts.app>

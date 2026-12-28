<x-layouts.app title="Backup">
    <x-page-header title="Backup" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Backup']]" />

    @if ($stale)
        <div class="alert alert-warning">The last backup is older than 7 days, or no backup has been made yet. Make a backup now.</div>
    @endif

    <div class="page-card mb-4">
        <p class="mb-3">
            Last backup:
            @if ($latest)
                <span class="num" dir="ltr">{{ $latest['created_at']->format('d-m-Y H:i') }}</span>
                — {{ $latest['name'] }}
            @else
                No backup yet
            @endif
        </p>
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('backups.store') }}">
                @csrf
                <button type="submit" class="btn btn-shop">Make a backup now</button>
            </form>
            <a href="{{ route('backups.download') }}" class="btn btn-outline-secondary">Download backup</a>
            <a href="{{ route('backups.restore') }}" class="btn btn-outline-danger">Restore backup</a>
        </div>
    </div>

    <div class="page-card">
        <h2 class="section-title">Saved files</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>File</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($latest)
                        <tr>
                            <td class="num" dir="ltr">
                                <a href="{{ route('backups.download', ['file' => $latest['name']]) }}" class="text-decoration-underline">
                                    {{ $latest['name'] }}
                                </a>
                            </td>
                        </tr>
                    @else
                        <tr><td class="empty-state">No backup files available.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
        <p class="form-text mt-3 mb-0">An automatic backup is made every night at 11:30. The last 30 files are kept.</p>
    </div>
</x-layouts.app>

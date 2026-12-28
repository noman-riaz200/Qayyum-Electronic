<x-layouts.app title="Preparing report">
    <x-page-header title="Preparing report" :crumbs="[['label' => 'Reports', 'url' => route('reports.index')], ['label' => 'Preparing']]" />
    <div class="page-card">
        @if (($state['status'] ?? '') === 'failed')
            <div class="alert alert-danger">The file could not be created. Please try again.</div>
        @elseif (empty($state))
            <div class="alert alert-warning">This file is no longer available. Download the report again.</div>
        @else
            <div class="loading-row" role="status">
                <span class="spinner-border" aria-hidden="true"></span>
                <p class="mb-0">The file for this long period is being prepared in the background. This page will refresh automatically.</p>
            </div>
            <meta http-equiv="refresh" content="4">
            <script>
                setTimeout(function () {
                    window.location.href = @json(route('reports.export.build', $token));
                }, 1200);
            </script>
            <a href="{{ route('reports.export.build', $token) }}" class="btn btn-shop">Build now</a>
        @endif
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Back to reports</a>
    </div>
</x-layouts.app>

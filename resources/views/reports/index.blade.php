<x-layouts.app title="Reports">
    <x-page-header title="Reports" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Reports']]">
        <x-slot:subtitle><x-period-label :period="$period" /></x-slot:subtitle>
    </x-page-header>

    @include('reports._period', ['action' => route('reports.index'), 'period' => $period])

    <div class="row g-3">
        @foreach ($reports as $key => $title)
            <div class="col-md-6">
                <a class="page-card report-card" href="{{ route('reports.show', array_merge(['report' => $key], $period->query())) }}">
                    <span class="stat-navy"><span class="stat-icon"><x-icon name="reports" :size="22" /></span></span>
                    <span>
                        <strong>{{ $title }}</strong>
                        <span class="d-block text-muted"><x-period-label :period="$period" /></span>
                    </span>
                </a>
            </div>
        @endforeach
    </div>
</x-layouts.app>

<x-layouts.app title="{{ $data['title'] }}">
    <x-page-header :title="$data['title']" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Reports', 'url' => route('reports.index')], ['label' => $data['title']]]">
        <x-slot:subtitle>Period: <x-period-label :period="$period" /></x-slot:subtitle>
        <x-slot:actions>
            <a class="btn btn-outline-secondary" href="{{ route('reports.print', array_merge(['report' => $report], $period->query(), request()->only(['days', 'customer_id']))) }}" target="_blank"><x-icon name="print" />Print</a>
            <a class="btn btn-success" href="{{ route('reports.excel', array_merge(['report' => $report], $period->query(), request()->only(['days', 'customer_id']))) }}"><x-icon name="download" />Excel</a>
            <a class="btn btn-danger" href="{{ route('reports.pdf', array_merge(['report' => $report], $period->query(), request()->only(['days', 'customer_id']))) }}"><x-icon name="download" />PDF</a>
        </x-slot:actions>
    </x-page-header>

    @include('reports._period', [
        'action' => route('reports.show', $report),
        'period' => $period,
        'filters' => $filters,
        'showCustomer' => $report === 'customer',
        'showDays' => $report === 'outstanding',
        'customers' => $data['customers'] ?? collect(),
    ])

    @include('reports._body', ['data' => $data, 'report' => $report, 'canUpdateRefunds' => true])

    @if (in_array($report, ['sales', 'customer'], true))
        <x-refund-update-dialog />
    @endif
</x-layouts.app>

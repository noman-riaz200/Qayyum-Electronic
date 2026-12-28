<x-layouts.app title="Payment history">
    <x-page-header :title="$sale->item_name.' — Payments'" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => $sale->item_name, 'url' => route('sales.show', $sale)], ['label' => 'Payments']]">
        <x-slot:actions>
            <a href="{{ route('sales.show', $sale) }}" class="btn btn-outline-secondary">Sale</a>
        </x-slot:actions>
    </x-page-header>

    <div class="page-card">
        @include('payments._table', ['payments' => $sale->payments, 'showSale' => false])
    </div>
</x-layouts.app>

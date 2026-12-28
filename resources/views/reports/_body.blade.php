@if ($report === 'summary')
    <div class="page-card">
        <table class="table table-striped sortable-table mb-0">
            <thead><tr><th>Detail</th><th>Amount</th></tr></thead>
            <tbody>
                @foreach ($data['rows'] as $row)
                    <tr>
                        <td class="wrap">{{ $row[0] }}</td>
                        <td>{{ is_numeric($row[1]) && $loop->index >= 2 ? \App\Support\Format::money($row[1]) : $row[1] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@elseif ($report === 'customer')
    @if ($data['customer'])
        <div class="page-card mb-3">
            <div><strong>Customer:</strong> {{ $data['customer']->name }} — Khata <span class="num" dir="ltr">{{ $data['customer']->khata_number }}</span></div>
            <div>Father's name: {{ $data['customer']->father_name }} — Phone: <span class="num" dir="ltr">{{ $data['customer']->phone }}</span> — CNIC: <span class="num" dir="ltr">{{ \App\Support\Format::cnic($data['customer']->cnic) }}</span></div>
            <div>Address: {{ $data['customer']->address }}</div>
            @foreach ($data['customer']->guarantors as $guarantor)
                <div>Guarantor: {{ $guarantor->name }} — <span class="num" dir="ltr">{{ $guarantor->phone }}</span> — <span class="num" dir="ltr">{{ \App\Support\Format::cnic($guarantor->cnic) }}</span></div>
            @endforeach
        </div>
        <div class="page-card">
            <div class="table-responsive">
                <table class="table table-striped sortable-table mb-0">
                    <thead>
                        <tr>
                            @foreach ($data['headings'] as $heading)
                                <th>{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['ledger'] as $row)
                            <tr class="{{ $row['reversed'] ? 'text-decoration-line-through text-muted' : '' }}">
                                <td><x-fmt-date :value="$row['date']" /></td>
                                <td>{{ $row['event'] }}</td>
                                <td class="wrap">{{ $row['item_name'] }}</td>
                                <td>{{ \App\Support\Format::money($row['total_amount']) }}</td>
                                <td>{{ \App\Support\Format::money($row['received']) }}</td>
                                <td class="num" dir="ltr">{{ $row['receipt_number'] ?: '—' }}</td>
                                <td>{{ \App\Support\Format::money($row['balance']) }}</td>
                                <td>{{ \App\Support\Format::money($row['refund_amount']) }}</td>
                                <td class="wrap">{{ $row['reason'] ?: '—' }}</td>
                                <td>
                                    {{ $row['refund_status'] ?: '—' }}
                                    @if ($canUpdateRefunds ?? false)
                                        <x-refund-update-button :purchase-return="$row['purchase_return'] ?? null" :item="$row['item_name']" />
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="empty-state">No entries in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="alert alert-warning">Select a customer to view the ledger.</div>
    @endif
@elseif ($report === 'upcoming')
    @forelse ($data['grouped'] as $date => $rows)
        <div class="page-card mb-3">
            <h2 class="h6"><x-fmt-date :value="$date" /> — Expected {{ \App\Support\Format::money($rows->sum(fn ($row) => $row->remainingDue())) }}</h2>
            <div class="table-responsive">
                <table class="table table-striped sortable-table mb-0">
                    <thead><tr><th>Khata</th><th>Customer</th><th>Item</th><th>Installment</th></tr></thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td class="num" dir="ltr">{{ $row->sale?->customer?->khata_number }}</td>
                                <td class="wrap">{{ $row->sale?->customer?->name }}</td>
                                <td class="wrap">{{ $row->sale?->item_name }}</td>
                                <td>{{ \App\Support\Format::money($row->remainingDue()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="page-card">No installments in this period.</div>
    @endforelse
    <div class="page-card">Total expected: {{ \App\Support\Format::money($data['expected_total']) }}</div>
@else
    <div class="page-card">
        <div class="table-responsive">
            <table class="table table-striped sortable-table mb-0">
                <thead>
                    <tr>
                        @foreach ($data['headings'] as $heading)
                            <th>{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data['rows'] as $row)
                        <tr class="{{ ($row[6] ?? '') === 'Reversed' ? 'text-decoration-line-through text-muted' : '' }}">
                            @foreach ($row as $index => $cell)
                                <td class="wrap">
                                    @if (in_array($index, $data['money_columns'] ?? [], true) && is_numeric($cell))
                                        {{ \App\Support\Format::money($cell) }}
                                    @elseif (is_string($cell) && preg_match('/^(\d{2}-\d{2}-\d{4}|\d{5}-\d{7}-\d|\d{4}-\d{7})$/', $cell) === 1)
                                        <span class="num" dir="ltr">{{ $cell }}</span>
                                    @else
                                        {{ $cell }}
                                    @endif
                                    @if (($canUpdateRefunds ?? false) && $report === 'sales' && $loop->last)
                                        <x-refund-update-button :purchase-return="$data['records'][$loop->parent->index]->purchaseReturn" :item="$data['records'][$loop->parent->index]->item_name" />
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($data['headings']) }}" class="empty-state">No records.</td></tr>
                    @endforelse
                </tbody>
                @if (! empty($data['totals_row']))
                    <tfoot>
                        <tr>
                            @foreach ($data['totals_row'] as $index => $cell)
                                <th>
                                    @if (in_array($index, $data['money_columns'] ?? [], true) && is_numeric($cell))
                                        {{ \App\Support\Format::money($cell) }}
                                    @else
                                        {{ $cell }}
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        @if ($report === 'collection')
            <h2 class="h6 mt-3">Daily collection</h2>
            <table class="table table-striped mb-0">
                <thead><tr><th>Date</th><th>Total</th></tr></thead>
                <tbody>
                    @foreach ($data['daily'] as $day)
                        <tr>
                            <td><x-fmt-date :value="$day['date']" /></td>
                            <td>{{ \App\Support\Format::money($day['total']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-2"><strong>Grand total:</strong> {{ \App\Support\Format::money($data['grand_total']) }}</div>
        @endif
    </div>
@endif

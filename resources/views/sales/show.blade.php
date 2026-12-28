<x-layouts.app title="Sale {{ $sale->id }}">
    <x-page-header :title="$sale->item_name" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => $sale->customer->name, 'url' => route('customers.show', $sale->customer)], ['label' => $sale->item_name]]">
        <x-slot:subtitle>Customer: {{ $sale->customer->name }} — Khata {{ $sale->customer->khata_number }}</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('sales.agreement', $sale) }}" class="btn btn-shop"><x-icon name="print" />Print agreement</a>
            <a href="{{ route('sales.card', $sale) }}" class="btn btn-outline-secondary">Installment card</a>
            <a href="{{ route('payments.create', ['sale_id' => $sale->id, 'customer_id' => $sale->customer_id]) }}" class="btn btn-success"><x-icon name="payment" />Collect Payment</a>
            <a href="{{ route('sales.payments', $sale) }}" class="btn btn-outline-secondary">Payments</a>
            <a href="{{ route('sales.edit', $sale) }}" class="btn btn-outline-secondary"><x-icon name="edit" />Edit</a>
            @if ($canMarkDefaulted)
                <form method="POST" action="{{ route('sales.default', $sale) }}" data-confirm="Mark this sale as defaulted?">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger">Mark defaulted</button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="stat-grid">
        <x-stat-card label="Total amount" :value="\App\Support\Format::money($sale->total_amount)" icon="wallet" />
        <x-stat-card label="Paid" :value="\App\Support\Format::money($sale->paidAmount())" icon="check" tone="success" />
        <x-stat-card label="Balance" :value="\App\Support\Format::money($sale->remaining_amount)" icon="alert" :tone="$sale->remaining_amount > 0 ? 'danger' : 'success'" />
        <x-stat-card label="Installment" :value="\App\Support\Format::money($sale->installment_amount)" icon="calendar" tone="warning" :hint="$sale->number_of_installments.' installments'" />
    </div>

    <div class="page-card mb-4">
        <h2 class="section-title">Sale details</h2>
        <div class="detail-grid">
            <div class="detail-item"><span>Date</span><x-fmt-date :value="$sale->sale_date" /></div>
            <div class="detail-item"><span>Engine / chassis</span><span class="num" dir="ltr">{{ $sale->engine_chassis_number ?: '—' }}</span></div>
            <div class="detail-item"><span>Status</span><x-status-badge :status="$sale->status" /></div>
            <div class="detail-item"><span>Advance</span>{{ \App\Support\Format::money($sale->advance_amount) }}</div>
            <div class="detail-item"><span>First installment</span><x-fmt-date :value="$sale->first_due_date" /></div>
            <div class="detail-item"><span>Penalty</span>{{ $sale->late_penalty_percent }}%</div>
            <div class="detail-item"><span>Guarantor</span>{{ $sale->guarantor?->name ?: '—' }} @if ($sale->guarantor?->phone)<span class="num" dir="ltr">{{ $sale->guarantor->phone }}</span>@endif</div>
            <div class="detail-item"><span>Notes</span>{{ $sale->notes ?: '—' }}</div>
        </div>
    </div>

    <div class="page-card mb-4">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <h2 class="section-title mb-0 border-0 pb-0">Installment schedule</h2>
            @if ($sale->status === 'active')
                @php
                    $remainingCount = $sale->installmentSchedules
                        ->filter(fn ($row) => ! $row->isFullyPaid())
                        ->count();
                @endphp
                <button
                    type="button"
                    class="btn btn-sm btn-outline-secondary"
                    data-schedule-edit
                    data-action="{{ route('sales.installment-schedule.update', $sale) }}"
                    data-customer="{{ $sale->customer->name }}"
                    data-item="{{ $sale->item_name }}"
                    data-total="{{ $sale->total_amount }}"
                    data-paid="{{ $sale->paidAmount() }}"
                    data-balance="{{ $sale->remaining_amount }}"
                    data-paid-count="{{ $sale->installmentSchedules->filter(fn ($row) => $row->isFullyPaid())->count() }}"
                    data-current-count="{{ $remainingCount }}"
                    data-old-installment="{{ $sale->installment_amount }}"
                >
                    <x-icon name="edit" :size="17" />Edit
                </button>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Number</th>
                        <th>Date</th>
                        <th>Amount due</th>
                        <th>Paid</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sale->installmentSchedules as $row)
                        <tr>
                            <td>{{ $row->installment_number }}</td>
                            <td><x-fmt-date :value="$row->due_date" /></td>
                            <td>{{ \App\Support\Format::money($row->amount_due) }}</td>
                            <td>{{ \App\Support\Format::money($row->amount_paid) }}</td>
                            <td>
                                @if ($row->status === 'paid')
                                    <x-status-badge status="paid" />
                                @elseif ($row->due_date->lt(now()->startOfDay()) && ! $row->isFullyPaid())
                                    <x-status-badge status="overdue" />
                                @elseif ($row->status === 'partial')
                                    <x-status-badge status="partial" />
                                @else
                                    <x-status-badge status="pending" class="schedule-pending" />
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">No schedule.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="page-card">
        <h2 class="section-title">Payments for this sale</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Receipt</th>
                        <th>Amount</th>
                        <th>Type</th>
                        <th>Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sale->payments as $payment)
                        <tr class="{{ $payment->isReversed() ? 'text-decoration-line-through text-muted' : '' }}">
                            <td><x-fmt-date :value="$payment->payment_date" /></td>
                            <td><a href="{{ route('payments.receipt', $payment) }}" class="num" dir="ltr">{{ $payment->receipt_number }}</a></td>
                            <td>{{ \App\Support\Format::money($payment->amount_paid) }}</td>
                            <td><x-status-badge :status="$payment->payment_type" /></td>
                            <td>{{ \App\Support\Format::money($payment->balance_after) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">No payments.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="page-card mt-4">
        <h2 class="section-title">Remaining schedule change history</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>User</th>
                        <th>Customer</th>
                        <th>Count change</th>
                        <th>Installment change</th>
                        <th>Balance</th>
                        <th>Paid installments preserved</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sale->installmentScheduleChanges as $change)
                        <tr>
                            <td class="num" dir="ltr">{{ $change->created_at?->format('d-m-Y H:i') }}</td>
                            <td>{{ $change->user?->name ?? 'System' }}</td>
                            <td>{{ $change->customer_name ?: '—' }} <span class="num" dir="ltr">(#{{ $change->customer_id ?: '—' }})</span></td>
                            <td>{{ $change->old_remaining_count }} → {{ $change->new_remaining_count }}</td>
                            <td>{{ \App\Support\Format::money($change->old_installment_amount) }} → {{ \App\Support\Format::money($change->new_installment_amount) }}</td>
                            <td>{{ \App\Support\Format::money($change->remaining_balance) }}</td>
                            <td>{{ $change->paid_installments_preserved }}</td>
                            <td class="wrap">{{ $change->note }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">No schedule changes.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="scheduleEditDialog" tabindex="-1" aria-labelledby="scheduleEditDialogTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form method="POST" action="" class="modal-content" id="scheduleEditForm">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h2 class="modal-title h5" id="scheduleEditDialogTitle">Edit remaining installment schedule</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="detail-grid mb-3">
                        <div class="detail-item"><span>Customer</span><span id="scheduleEditCustomer"></span></div>
                        <div class="detail-item"><span>Product</span><span id="scheduleEditItem"></span></div>
                        <div class="detail-item"><span>Original total amount</span><span id="scheduleEditTotal"></span></div>
                        <div class="detail-item"><span>Total already paid</span><span id="scheduleEditPaid"></span></div>
                        <div class="detail-item"><span>Current remaining balance</span><span id="scheduleEditBalance"></span></div>
                        <div class="detail-item"><span>Fully paid installments</span><span id="scheduleEditPaidCount"></span></div>
                        <div class="detail-item"><span>Current remaining installments</span><span id="scheduleEditCurrentCount"></span></div>
                    </div>
                    <div class="mb-3">
                        <label for="scheduleEditCount" class="form-label">New remaining installments <span class="required-mark">*</span></label>
                        <input type="number" name="remaining_installment_count" id="scheduleEditCount" class="form-control" min="1" max="120" required>
                        <div class="d-flex gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-schedule-count="10">10</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-schedule-count="12">12</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-schedule-count="20">20</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-schedule-count="24">24</button>
                        </div>
                    </div>
                    <div class="alert alert-warning" id="scheduleEditPreview" hidden>
                        <strong>Confirm schedule change</strong>
                        <div>Previous remaining installments: <span id="scheduleEditPreviousCount"></span></div>
                        <div>New remaining installments: <span id="scheduleEditNewCount"></span></div>
                        <div>Previous installment amount: <span id="scheduleEditPreviousAmount"></span></div>
                        <div>New installment amount: <span id="scheduleEditNewAmount"></span></div>
                        <div>Outstanding balance: <span id="scheduleEditSummaryBalance"></span></div>
                    </div>
                    <div>
                        <label for="scheduleEditNote" class="form-label">Reason for change <span class="required-mark">*</span></label>
                        <textarea name="note" id="scheduleEditNote" class="form-control" rows="3" maxlength="1000" required></textarea>
                        <div class="form-text">This reason will be kept permanently in the schedule change history.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-shop">Confirm and save</button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>

<x-layouts.app title="Khata {{ $customer->khata_number }}">
    <x-page-header :title="$customer->name" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Customers', 'url' => route('customers.index')], ['label' => $customer->name]]">
        <x-slot:subtitle>Khata number: {{ $customer->khata_number }}</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('sales.create', ['customer_id' => $customer->id]) }}" class="btn btn-shop"><x-icon name="sale" />New Sale</a>
            <a href="{{ route('payments.create', ['customer_id' => $customer->id]) }}" class="btn btn-success"><x-icon name="payment" />Collect Payment</a>
            <a href="{{ route('customers.edit', $customer) }}" class="btn btn-outline-secondary"><x-icon name="edit" />Edit</a>
            <form method="POST" action="{{ route('customers.destroy', $customer) }}" data-confirm="Delete this customer?">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger" @disabled($customer->hasOutstandingBalance())>
                    Delete
                </button>
            </form>
        </x-slot:actions>
    </x-page-header>

    @if ($overdue->isNotEmpty())
        <div class="alert alert-danger">
            <strong>Overdue installments</strong>
            <ul class="mb-0">
                @foreach ($overdue as $row)
                    <li>
                        {{ $row->sale->item_name }} —
                        Installment {{ $row->installment_number }} —
                        <x-fmt-date :value="$row->due_date" /> —
                        Remaining {{ \App\Support\Format::money($row->remainingDue()) }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($customer->hasOutstandingBalance())
        <div class="alert alert-warning">A customer with an outstanding balance cannot be deleted.</div>
    @endif

    <div class="page-card mb-4">
        <div class="text-muted">Total outstanding</div>
        <div class="balance-hero {{ $customer->hasOutstandingBalance() ? 'text-danger' : 'text-success' }}">
            {{ \App\Support\Format::money($customer->totalOutstandingBalance()) }}
        </div>
    </div>

    <div class="stat-grid">
        <x-stat-card label="Total purchases" :value="$summary['products']" icon="sale" />
        <x-stat-card label="Active plans" :value="$summary['active']" icon="calendar" tone="navy" />
        <x-stat-card label="Total amount" :value="\App\Support\Format::money($summary['total_amount'])" icon="wallet" />
        <x-stat-card label="Total paid" :value="\App\Support\Format::money($summary['total_paid'])" icon="check" tone="success" />
        <x-stat-card label="Total balance" :value="\App\Support\Format::money($summary['outstanding'])" icon="alert" :tone="$summary['outstanding'] > 0 ? 'danger' : 'success'" />
        <x-stat-card
            label="Next installment"
            :value="$summary['next_due_date'] ? \App\Support\Format::money($summary['next_due_amount']) : '—'"
            icon="calendar"
            tone="warning"
            :hint="$summary['next_due_date'] ? \App\Support\Format::date($summary['next_due_date']) : null"
        />
    </div>

    <div class="page-card mb-4">
        <h2 class="section-title">Customer information</h2>
        <div class="detail-grid">
            <div class="detail-item"><span>Father's name</span>{{ $customer->father_name ?: '—' }}</div>
            <div class="detail-item"><span>CNIC</span><span class="num" dir="ltr">{{ \App\Support\Format::cnic($customer->cnic) }}</span></div>
            <div class="detail-item"><span>Phone</span><x-phone-actions :phone="$customer->phone" /></div>
            <div class="detail-item"><span>Occupation</span>{{ $customer->occupation ?: '—' }}</div>
            <div class="detail-item"><span>Work address</span>{{ $customer->shop_or_work_address ?: '—' }}</div>
            <div class="detail-item"><span>Address</span>{{ $customer->address ?: '—' }}</div>
            <div class="detail-item"><span>Notes</span>{{ $customer->notes ?: '—' }}</div>
        </div>
    </div>

    <div class="page-card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
            <h2 class="section-title mb-0 border-0 pb-0">Guarantor information</h2>
            <a href="{{ route('customers.guarantors.create', $customer) }}" class="btn btn-sm btn-outline-secondary">New guarantor</a>
        </div>
        @forelse ($customer->guarantors as $guarantor)
            <div class="form-section mb-3">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <strong>{{ $guarantor->name }}</strong>
                    <a href="{{ route('guarantors.edit', $guarantor) }}" class="btn btn-sm btn-outline-secondary">Edit guarantor</a>
                </div>
                <div class="detail-grid">
                    <div class="detail-item"><span>Father's name</span>{{ $guarantor->father_name ?: '—' }}</div>
                    <div class="detail-item"><span>CNIC</span><span class="num" dir="ltr">{{ \App\Support\Format::cnic($guarantor->cnic) }}</span></div>
                    <div class="detail-item"><span>Phone</span><x-phone-actions :phone="$guarantor->phone" /></div>
                    <div class="detail-item"><span>Occupation</span>{{ $guarantor->occupation ?: '—' }}</div>
                    <div class="detail-item"><span>Work address</span>{{ $guarantor->work_address ?: '—' }}</div>
                    <div class="detail-item"><span>Address</span>{{ $guarantor->address ?: '—' }}</div>
                </div>
            </div>
        @empty
            <p class="mb-0">No guarantor recorded.</p>
        @endforelse
    </div>

    <div class="page-card mb-4">
        <h2 class="section-title">Purchase history</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customer->sales as $sale)
                        <tr>
                            <td class="wrap"><a href="{{ route('sales.show', $sale) }}">{{ $sale->item_name }}</a></td>
                            <td><x-fmt-date :value="$sale->sale_date" /></td>
                            <td>{{ \App\Support\Format::money($sale->total_amount) }}</td>
                            <td>{{ \App\Support\Format::money($sale->paidAmount()) }}</td>
                            <td>{{ \App\Support\Format::money($sale->remaining_amount) }}</td>
                            <td>
                                <x-status-badge :status="$sale->status" />
                                @if ($sale->purchaseReturn)
                                    <div class="small text-muted mt-1">
                                        Return date: <x-fmt-date :value="$sale->purchaseReturn->return_date" /><br>
                                        Reason: {{ $sale->purchaseReturn->reason }}<br>
                                        Refund: {{ \App\Support\Format::money($sale->purchaseReturn->refund_amount) }} —
                                        {{ $sale->purchaseReturn->refundStatusLabel() }}
                                    </div>
                                    <x-refund-update-button :purchase-return="$sale->purchaseReturn" :item="$sale->item_name" />
                                @endif
                            </td>
                            <td>
                                @if ($sale->purchaseReturn)
                                    <span class="text-muted">Already returned</span>
                                @else
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        data-purchase-return
                                        data-action="{{ route('sales.returns.store', $sale) }}"
                                        data-customer="{{ $customer->name }}"
                                        data-item="{{ $sale->item_name }}"
                                        data-sale-date="{{ \App\Support\Format::date($sale->sale_date) }}"
                                        data-total="{{ \App\Support\Format::money($sale->total_amount) }}"
                                        data-paid="{{ \App\Support\Format::money($sale->paidAmount()) }}"
                                        data-outstanding="{{ \App\Support\Format::money($sale->remaining_amount) }}"
                                        data-refund="{{ \App\Support\Format::money($sale->paidAmount()) }}"
                                        data-refund-required="{{ $sale->paidAmount() > 0 ? '1' : '0' }}"
                                    >
                                        <x-icon name="return" :size="17" />Return
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-state">No purchases yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="page-card mb-4">
        <h2 class="section-title">Active installment plans</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Installment</th>
                        <th>Balance</th>
                        <th>Next date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customer->sales->whereIn('status', ['active', 'defaulted']) as $sale)
                        @php
                            $next = $sale->installmentSchedules->first(fn ($row) => ! $row->isFullyPaid());
                            $remainingCount = $sale->installmentSchedules
                                ->filter(fn ($row) => ! $row->isFullyPaid())
                                ->count();
                        @endphp
                        <tr>
                            <td class="wrap"><a href="{{ route('sales.show', $sale) }}">{{ $sale->item_name }}</a></td>
                            <td>{{ \App\Support\Format::money($sale->installment_amount) }}</td>
                            <td>{{ \App\Support\Format::money($sale->remaining_amount) }}</td>
                            <td>{{ $next ? '' : '—' }}@if ($next)<x-fmt-date :value="$next->due_date" />@endif</td>
                            <td><x-status-badge :status="$sale->status" /></td>
                            <td>
                                <a href="{{ route('payments.create', ['sale_id' => $sale->id, 'customer_id' => $customer->id]) }}" class="btn btn-sm btn-success">Collect Payment</a>
                                @if ($sale->status === 'active')
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary"
                                        data-schedule-edit
                                        data-action="{{ route('sales.installment-schedule.update', $sale) }}"
                                        data-item="{{ $sale->item_name }}"
                                        data-balance="{{ $sale->remaining_amount }}"
                                        data-current-count="{{ $remainingCount }}"
                                    >
                                        <x-icon name="edit" :size="17" />Edit schedule
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">No active installment plan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="page-card mb-4">
        <h2 class="section-title">Completed installment plans</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customer->sales->where('status', 'completed') as $sale)
                        <tr>
                            <td class="wrap"><a href="{{ route('sales.show', $sale) }}">{{ $sale->item_name }}</a></td>
                            <td><x-fmt-date :value="$sale->sale_date" /></td>
                            <td>{{ \App\Support\Format::money($sale->total_amount) }}</td>
                            <td><x-status-badge status="completed" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">No completed plan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="page-card">
        <h2 class="section-title">Payment history</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Receipt number</th>
                        <th>Item</th>
                        <th>Amount</th>
                        <th>Type</th>
                        <th>Balance after payment</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customer->payments as $payment)
                        <tr class="{{ $payment->isReversed() ? 'text-decoration-line-through text-muted' : '' }}">
                            <td><x-fmt-date :value="$payment->payment_date" /></td>
                            <td><a href="{{ route('payments.receipt', $payment) }}" class="num" dir="ltr">{{ $payment->receipt_number }}</a></td>
                            <td class="wrap">{{ $payment->sale?->item_name ?: '—' }}</td>
                            <td>{{ \App\Support\Format::money($payment->amount_paid) }}</td>
                            <td><x-status-badge :status="$payment->payment_type" /></td>
                            <td>{{ \App\Support\Format::money($payment->balance_after) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state">No payments yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="purchaseReturnDialog" tabindex="-1" aria-labelledby="purchaseReturnDialogTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form method="POST" action="" class="modal-content" id="purchaseReturnForm" data-purchase-return-form>
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h5" id="purchaseReturnDialogTitle">Return purchase</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="detail-grid mb-3">
                        <div class="detail-item"><span>Customer</span><span id="purchaseReturnCustomer"></span></div>
                        <div class="detail-item"><span>Product</span><span id="purchaseReturnItem"></span></div>
                        <div class="detail-item"><span>Purchase date</span><span id="purchaseReturnSaleDate"></span></div>
                        <div class="detail-item"><span>Total purchase amount</span><span id="purchaseReturnTotal"></span></div>
                        <div class="detail-item"><span>Already paid</span><span id="purchaseReturnPaid"></span></div>
                        <div class="detail-item"><span>Outstanding balance</span><span id="purchaseReturnOutstanding"></span></div>
                        <div class="detail-item"><span>Refund amount</span><span id="purchaseReturnRefund"></span></div>
                    </div>

                    <div class="mb-3">
                        <label for="purchaseReturnDate" class="form-label">Return date <span class="required-mark">*</span></label>
                        <input type="date" name="return_date" id="purchaseReturnDate" class="form-control" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="mb-3">
                        <label for="purchaseReturnReason" class="form-label">Return reason <span class="required-mark">*</span></label>
                        <textarea name="reason" id="purchaseReturnReason" class="form-control" rows="3" maxlength="1000" required></textarea>
                    </div>
                    <div>
                        <label for="purchaseReturnRefundStatus" class="form-label">Refund status <span class="required-mark">*</span></label>
                        <select name="refund_status" id="purchaseReturnRefundStatus" class="form-select" required></select>
                        <div class="form-text">A pending refund remains payable to the customer. A paid refund records that it was already handed over.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><x-icon name="return" :size="17" />Confirm return</button>
                </div>
            </form>
        </div>
    </div>

    <x-refund-update-dialog />

    <div class="modal fade" id="scheduleEditDialog" tabindex="-1" aria-labelledby="scheduleEditDialogTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="" class="modal-content" id="scheduleEditForm">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h2 class="modal-title h5" id="scheduleEditDialogTitle">Edit remaining installment schedule</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <strong id="scheduleEditItem"></strong><br>
                        Remaining balance: <span id="scheduleEditBalance"></span><br>
                        Current remaining installments: <span id="scheduleEditCurrentCount"></span>
                    </div>
                    <div class="mb-3">
                        <label for="scheduleEditCount" class="form-label">New remaining installment count <span class="required-mark">*</span></label>
                        <input type="number" name="remaining_installment_count" id="scheduleEditCount" class="form-control" min="1" max="120" required>
                        <div class="d-flex gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-schedule-count="10">10</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-schedule-count="20">20</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-schedule-count="24">24</button>
                        </div>
                    </div>
                    <div class="alert alert-warning" id="scheduleEditPreview" hidden></div>
                    <div>
                        <label for="scheduleEditNote" class="form-label">Change note <span class="required-mark">*</span></label>
                        <textarea name="note" id="scheduleEditNote" class="form-control" rows="3" maxlength="1000" required></textarea>
                        <div class="form-text">Explain why the remaining schedule is changing. This note is kept in the financial activity log.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-shop">Recalculate schedule</button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>

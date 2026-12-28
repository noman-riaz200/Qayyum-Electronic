<x-layouts.app title="Dashboard">
    <x-page-header title="Dashboard" :crumbs="[['label' => 'Dashboard']]">
        <x-slot:subtitle>Today's collections, due installments, and outstanding balances at a glance</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('sales.create') }}" class="btn btn-shop"><x-icon name="sale" />New Sale</a>
            <a href="{{ route('payments.create') }}" class="btn btn-success"><x-icon name="payment" />Collect Payment</a>
        </x-slot:actions>
    </x-page-header>

    <div class="stat-grid">
        <x-stat-card label="Total customers" :value="$summary['total_customers']" icon="customers" tone="navy" :href="route('customers.index')" />
        <x-stat-card label="Active installment plans" :value="$summary['active_sales']" icon="sale" tone="navy" :href="route('dashboard').'#upcoming'" />
        <x-stat-card label="Total outstanding" :value="\App\Support\Format::money($summary['outstanding'])" icon="wallet" tone="warning" :href="route('customers.index')" />
        <x-stat-card label="Collected today" :value="\App\Support\Format::money($summary['received_today'])" icon="payment" tone="success" :href="route('payments.index', ['from' => now()->toDateString(), 'to' => now()->toDateString()])" />
        <x-stat-card label="Collected this month" :value="\App\Support\Format::money($summary['received_month'])" icon="reports" tone="success" :href="route('payments.index', ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString()])" />
        <x-stat-card label="Due today" :value="$summary['due_today_count']" icon="calendar" tone="warning" :href="route('dashboard').'#due-today'" :hint="\App\Support\Format::money($summary['due_today_amount'])" />
        <x-stat-card label="Overdue installments" :value="$summary['overdue_count']" icon="alert" tone="danger" :href="route('dashboard').'#overdue'" :hint="\App\Support\Format::money($summary['overdue_amount'])" />
    </div>

    <div class="page-card mb-4" id="due-today">
        <h2 class="section-title">Due today</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Item</th>
                        <th>Installment</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dueToday as $row)
                        <tr>
                            <td class="wrap">
                                <a href="{{ route('customers.show', $row['customer']) }}">{{ $row['customer_name'] }}</a>
                            </td>
                            <td><x-phone-actions :phone="$row['phone']" /></td>
                            <td class="wrap">{{ $row['item_name'] }}</td>
                            <td>{{ \App\Support\Format::money($row['amount']) }}</td>
                            <td>
                                <a href="{{ route('payments.create', ['sale_id' => $row['sale']->id, 'customer_id' => $row['customer']->id]) }}" class="btn btn-sm btn-success">Collect Payment</a>
                                @if ($row['whatsapp_url'])
                                    <a href="{{ $row['whatsapp_url'] }}" class="btn btn-sm btn-outline-success" target="_blank" rel="noopener">WhatsApp</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">No installments are due today.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="page-card mb-4" id="overdue">
        <h2 class="section-title">Overdue customers</h2>
        <div class="table-responsive overdue-list">
            <table class="table table-striped table-hover overdue-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Item</th>
                        <th>Days late</th>
                        <th>Overdue installments</th>
                        <th>Overdue amount</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($overdueSales as $row)
                        @php $tel = \App\Support\Phone::tel($row['phone']); @endphp
                        <tr>
                            <td class="overdue-name">
                                <a href="{{ route('customers.show', $row['customer']) }}" title="{{ $row['customer_name'] }}" dir="auto">{{ $row['customer_name'] }}</a>
                            </td>
                            <td>
                                <div class="overdue-phone">
                                    <span class="num" dir="ltr">{{ $row['phone'] }}</span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary copy-phone" data-phone="{{ $row['phone'] }}" title="Copy" aria-label="Copy phone number"><x-icon name="copy" :size="17" /><x-icon name="check" :size="17" /></button>
                                    @if ($tel)
                                        <a href="{{ $tel }}" class="btn btn-sm btn-outline-success" title="Call" aria-label="Call"><x-icon name="phone" :size="17" /></a>
                                    @endif
                                    @if ($row['whatsapp_url'])
                                        <a href="{{ $row['whatsapp_url'] }}" class="btn btn-sm btn-outline-success" target="_blank" rel="noopener" title="WhatsApp" aria-label="WhatsApp"><x-icon name="whatsapp" :size="18" /></a>
                                    @endif
                                </div>
                            </td>
                            <td class="overdue-item"><span title="{{ $row['item_name'] }}" dir="auto">{{ $row['item_name'] }}</span></td>
                            <td>
                                <span dir="ltr" @class(['status-badge', 'badge-danger' => $row['days_late'] > 30, 'badge-warning' => $row['days_late'] <= 30]) @if ($row['days_late'] > 30) title="More than 30 days" @endif>{{ $row['days_late'] }} {{ $row['days_late'] == 1 ? 'day' : 'days' }}</span>
                            </td>
                            <td>{{ $row['late_count'] }}</td>
                            <td>{{ \App\Support\Format::money($row['overdue_amount']) }}</td>
                            <td class="overdue-action">
                                <div class="overdue-buttons">
                                    <a href="{{ route('payments.create', ['sale_id' => $row['sale']->id, 'customer_id' => $row['customer']->id]) }}" class="btn btn-sm btn-success" title="Collect Payment" dir="ltr">Collect<span>&nbsp;Payment</span></a>
                                    @if ($row['can_mark_defaulted'])
                                        <form method="POST" action="{{ route('sales.default', $row['sale']) }}" data-confirm="Mark this sale as defaulted?">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Mark defaulted" dir="ltr"><span>Mark&nbsp;</span>defaulted</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">No overdue installments.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="page-card mb-4" id="upcoming">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="section-title mb-0 border-0 pb-0">Upcoming installments</h2>
            <form method="GET" action="{{ route('dashboard') }}" class="d-flex align-items-center gap-2">
                <label class="form-label mb-0" for="days">Days</label>
                <select name="days" id="days" class="form-select" onchange="this.form.submit()">
                    @foreach ($upcomingOptions as $option)
                        <option value="{{ $option }}" @selected($upcomingDays === $option)>{{ $option }} days</option>
                    @endforeach
                </select>
            </form>
        </div>

        @forelse ($upcoming as $date => $rows)
            <h3 class="h6 mt-3"><x-fmt-date :value="$date" /></h3>
            <div class="table-responsive mb-3">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Phone</th>
                            <th>Item</th>
                            <th>Installment</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td class="wrap">
                                    <a href="{{ route('customers.show', $row['customer']) }}">{{ $row['customer_name'] }}</a>
                                </td>
                                <td><x-phone-actions :phone="$row['phone']" /></td>
                                <td class="wrap">{{ $row['item_name'] }}</td>
                                <td>{{ \App\Support\Format::money($row['amount']) }}</td>
                                <td>
                                    <a href="{{ route('payments.create', ['sale_id' => $row['sale']->id, 'customer_id' => $row['customer']->id]) }}" class="btn btn-sm btn-success">Collect Payment</a>
                                    @if ($row['whatsapp_url'])
                                        <a href="{{ $row['whatsapp_url'] }}" class="btn btn-sm btn-outline-success" target="_blank" rel="noopener">WhatsApp</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <p class="mb-0">No installments in the next {{ $upcomingDays }} days.</p>
        @endforelse
    </div>

    <div class="page-card mb-4">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <h2 class="section-title mb-0 border-0 pb-0">Recent payments</h2>
            <a href="{{ route('payments.index') }}" class="btn btn-sm btn-outline-secondary">All payments</a>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Receipt</th>
                        <th>Customer</th>
                        <th>Item</th>
                        <th>Amount</th>
                        <th>Type</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentPayments as $payment)
                        <tr class="{{ $payment->isReversed() ? 'text-decoration-line-through text-muted' : '' }}">
                            <td><x-fmt-date :value="$payment->payment_date" /></td>
                            <td><a href="{{ route('payments.receipt', $payment) }}" class="num" dir="ltr">{{ $payment->receipt_number }}</a></td>
                            <td class="wrap">{{ $payment->customer?->name ?: '—' }}</td>
                            <td class="wrap">{{ $payment->sale?->item_name ?: '—' }}</td>
                            <td>{{ \App\Support\Format::money($payment->amount_paid) }}</td>
                            <td><x-status-badge :status="$payment->payment_type" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">No payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="page-card">
        <h2 class="section-title">Recent sales</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Item</th>
                        <th>Total</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentSales as $sale)
                        <tr>
                            <td><x-fmt-date :value="$sale->sale_date" /></td>
                            <td class="wrap">
                                @if ($sale->customer)
                                    <a href="{{ route('customers.show', $sale->customer) }}">{{ $sale->customer->name }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="wrap">{{ $sale->item_name }}</td>
                            <td>{{ \App\Support\Format::money($sale->total_amount) }}</td>
                            <td>{{ \App\Support\Format::money($sale->remaining_amount) }}</td>
                            <td><x-status-badge :status="$sale->status" /></td>
                            <td><a href="{{ route('sales.show', $sale) }}" class="btn btn-sm btn-outline-secondary">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">No sales yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showDailyAlert)
        <div class="modal fade" id="dailyDueAlert" tabindex="-1" aria-labelledby="dailyDueAlertLabel" aria-hidden="true" data-dismiss-url="{{ route('dashboard.alert.dismiss') }}">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="dailyDueAlertLabel">Today's reminder</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        {{ $summary['due_today_count'] }} installments are due today and {{ $summary['overdue_customers'] }} customers are overdue.
                    </div>
                    <div class="modal-footer">
                        <form method="POST" action="{{ route('dashboard.alert.dismiss') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary">Close</button>
                        </form>
                        <a href="{{ route('dashboard') }}#due-today" class="btn btn-shop" data-bs-dismiss="modal">Open list</a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-layouts.app>

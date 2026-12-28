<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\InstallmentSchedule;
use App\Models\Payment;
use App\Models\Sale;
use App\Support\Format;
use App\Support\ReportPeriod;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * @return array<string, string>
     */
    public static function reports(): array
    {
        return [
            'summary' => 'Shop ledger summary',
            'installments' => 'Customers on installment',
            'outstanding' => 'Outstanding balance',
            'overdue' => 'Overdue report',
            'collection' => 'Collection report',
            'sales' => 'Sales report',
            'upcoming' => 'Upcoming installments',
            'customer' => 'One customer ledger',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function build(string $report, ReportPeriod $period, array $filters = []): array
    {
        return match ($report) {
            'installments' => $this->installments($period),
            'outstanding' => $this->outstanding($period, $filters),
            'overdue' => $this->overdue($period),
            'collection' => $this->collection($period),
            'sales' => $this->sales($period),
            'upcoming' => $this->upcoming($period),
            'customer' => $this->customerLedger($period, $filters),
            default => $this->summary($period),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(ReportPeriod $period): array
    {
        $sales = Sale::query()
            ->whereDate('sale_date', '>=', $period->fromDate())
            ->whereDate('sale_date', '<=', $period->toDate());

        $payments = $this->periodPayments($period);

        $advance = (int) (clone $payments)->where('payment_type', Payment::TYPE_ADVANCE)->sum('amount_paid');
        $installments = (int) (clone $payments)->where('payment_type', Payment::TYPE_INSTALLMENT)->sum('amount_paid');
        $penalties = (int) (clone $payments)->where('payment_type', Payment::TYPE_PENALTY)->sum('amount_paid');
        $other = (int) (clone $payments)->where('payment_type', Payment::TYPE_OTHER)->sum('amount_paid');

        $totals = [
            'customers_bought' => (int) (clone $sales)->distinct()->count('customer_id'),
            'sales_count' => (clone $sales)->count(),
            'sales_value' => (int) (clone $sales)->sum('total_amount'),
            'advance' => $advance,
            'installments' => $installments,
            'penalties' => $penalties,
            'received' => $advance + $installments + $penalties + $other,
            'outstanding' => $this->outstandingAt($period->toDate()),
        ];

        return [
            'title' => self::reports()['summary'],
            'period' => $period,
            'totals' => $totals,
            'headings' => ['Detail', 'Amount'],
            'rows' => [
                ['Customers who bought', $totals['customers_bought']],
                ['New sales', $totals['sales_count']],
                ['Total sales', $totals['sales_value']],
                ['Advance collected', $totals['advance']],
                ['Installments collected', $totals['installments']],
                ['Penalty collected', $totals['penalties']],
                ['Total collected', $totals['received']],
                ['Outstanding at period end', $totals['outstanding']],
            ],
            'money_columns' => [],
            'money_rows' => [2, 3, 4, 5, 6, 7],
            'totals_row' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function installments(ReportPeriod $period): array
    {
        $customers = Customer::query()
            ->whereHas('sales', fn (Builder $query) => $query->where('status', Sale::STATUS_ACTIVE))
            ->with([
                'sales' => fn ($query) => $query->where('status', Sale::STATUS_ACTIVE)->with('installmentSchedules'),
            ])
            ->get()
            ->map(function (Customer $customer) {
                $sales = $customer->sales;
                $next = $sales->flatMap->installmentSchedules
                    ->filter(fn (InstallmentSchedule $row) => ! $row->isFullyPaid())
                    ->sortBy('due_date')
                    ->first();

                return [
                    'khata_number' => $customer->khata_number,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'items' => $sales->pluck('item_name')->implode(', '),
                    'total_amount' => (int) $sales->sum('total_amount'),
                    'paid' => (int) $sales->sum(fn (Sale $sale) => $sale->paidAmount()),
                    'remaining' => (int) $sales->sum('remaining_amount'),
                    'next_due_date' => $next?->due_date,
                    'next_amount' => $next?->remainingDue() ?? 0,
                ];
            })
            ->sortByDesc('remaining')
            ->values();

        $rows = $customers->map(fn (array $row) => [
            $row['khata_number'],
            $row['name'],
            $row['phone'],
            $row['items'],
            $row['total_amount'],
            $row['paid'],
            $row['remaining'],
            Format::date($row['next_due_date']),
            $row['next_amount'],
        ])->all();

        return [
            'title' => self::reports()['installments'],
            'period' => $period,
            'records' => $customers,
            'headings' => ['Khata number', 'Name', 'Phone', 'Items bought', 'Total', 'Paid', 'Remaining', 'Next date', 'Next installment'],
            'rows' => $rows,
            'money_columns' => [4, 5, 6, 8],
            'totals_row' => [
                'Total',
                '',
                '',
                '',
                (int) $customers->sum('total_amount'),
                (int) $customers->sum('paid'),
                (int) $customers->sum('remaining'),
                '',
                (int) $customers->sum('next_amount'),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function outstanding(ReportPeriod $period, array $filters = []): array
    {
        $days = (int) ($filters['days'] ?? 0);
        $cutoff = $days > 0 ? now()->startOfDay()->subDays($days) : null;

        $customers = Customer::query()
            ->whereHas('sales', fn (Builder $query) => $query->whereIn('status', [Sale::STATUS_ACTIVE, Sale::STATUS_DEFAULTED])->where('remaining_amount', '>', 0))
            ->with(['sales' => fn ($query) => $query->whereIn('status', [Sale::STATUS_ACTIVE, Sale::STATUS_DEFAULTED])])
            ->withMax(['payments as last_payment_date' => fn ($query) => $query->whereNull('reversed_at')->where('payment_type', '!=', Payment::TYPE_REVERSAL)], 'payment_date')
            ->get()
            ->map(function (Customer $customer) {
                return [
                    'khata_number' => $customer->khata_number,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'remaining' => (int) $customer->sales->sum('remaining_amount'),
                    'last_payment_date' => $customer->last_payment_date,
                ];
            })
            ->filter(function (array $row) use ($cutoff) {
                if ($row['remaining'] <= 0) {
                    return false;
                }
                if ($cutoff === null) {
                    return true;
                }
                if (! $row['last_payment_date']) {
                    return true;
                }

                return Carbon::parse($row['last_payment_date'])->lt($cutoff);
            })
            ->sortByDesc('remaining')
            ->values();

        return [
            'title' => self::reports()['outstanding'],
            'period' => $period,
            'records' => $customers,
            'days' => $days,
            'headings' => ['Khata number', 'Name', 'Phone', 'Remaining', 'Last payment'],
            'rows' => $customers->map(fn (array $row) => [
                $row['khata_number'],
                $row['name'],
                $row['phone'],
                $row['remaining'],
                Format::date($row['last_payment_date']),
            ])->all(),
            'money_columns' => [3],
            'totals_row' => ['Total', '', '', (int) $customers->sum('remaining'), ''],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function overdue(ReportPeriod $period): array
    {
        $today = now()->startOfDay();
        $groups = InstallmentSchedule::query()
            ->select('sale_id')
            ->selectRaw('COUNT(*) as late_count')
            ->selectRaw('SUM(amount_due - amount_paid) as overdue_amount')
            ->selectRaw('MIN(due_date) as oldest_due_date')
            ->whereIn('status', [InstallmentSchedule::STATUS_PENDING, InstallmentSchedule::STATUS_PARTIAL])
            ->whereColumn('amount_paid', '<', 'amount_due')
            ->whereDate('due_date', '<', $today->toDateString())
            ->whereHas('sale', fn (Builder $query) => $query->whereIn('status', [Sale::STATUS_ACTIVE, Sale::STATUS_DEFAULTED]))
            ->groupBy('sale_id')
            ->get();

        $sales = Sale::query()->with('customer')->whereIn('id', $groups->pluck('sale_id'))->get()->keyBy('id');

        $records = $groups->map(function (InstallmentSchedule $group) use ($sales, $today) {
            $sale = $sales->get($group->sale_id);
            $daysLate = $group->oldest_due_date ? (int) $today->diffInDays($group->oldest_due_date, false) * -1 : 0;

            return [
                'khata_number' => $sale?->customer?->khata_number,
                'name' => $sale?->customer?->name,
                'phone' => $sale?->customer?->phone,
                'item_name' => $sale?->item_name,
                'days_late' => $daysLate,
                'late_count' => (int) $group->late_count,
                'overdue_amount' => (int) $group->overdue_amount,
            ];
        })->sortByDesc('days_late')->values();

        return [
            'title' => self::reports()['overdue'],
            'period' => $period,
            'records' => $records,
            'headings' => ['Khata number', 'Name', 'Phone', 'Item', 'Days late', 'Overdue installments', 'Overdue amount'],
            'rows' => $records->map(fn (array $row) => [
                $row['khata_number'],
                $row['name'],
                $row['phone'],
                $row['item_name'],
                $row['days_late'],
                $row['late_count'],
                $row['overdue_amount'],
            ])->all(),
            'money_columns' => [6],
            'totals_row' => ['Total', '', '', '', '', (int) $records->sum('late_count'), (int) $records->sum('overdue_amount')],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function collection(ReportPeriod $period): array
    {
        $payments = Payment::query()
            ->with(['customer', 'sale'])
            ->whereDate('payment_date', '>=', $period->fromDate())
            ->whereDate('payment_date', '<=', $period->toDate())
            ->orderBy('payment_date')
            ->orderBy('id')
            ->lazy(200);

        $records = collect();
        foreach ($payments as $payment) {
            $records->push($payment);
        }

        $counted = $records->filter(fn (Payment $payment) => ! $payment->isReversed() && $payment->payment_type !== Payment::TYPE_REVERSAL);
        $daily = $counted->groupBy(fn (Payment $payment) => $payment->payment_date->toDateString())
            ->map(fn (Collection $rows, string $date) => [
                'date' => $date,
                'total' => (int) $rows->sum('amount_paid'),
            ])->values();

        return [
            'title' => self::reports()['collection'],
            'period' => $period,
            'records' => $records,
            'daily' => $daily,
            'grand_total' => (int) $counted->sum('amount_paid'),
            'headings' => ['Date', 'Receipt', 'Customer', 'Item', 'Amount', 'Type', 'Status'],
            'rows' => $records->map(fn (Payment $payment) => [
                Format::date($payment->payment_date),
                $payment->receipt_number,
                $payment->customer?->name,
                $payment->sale?->item_name,
                $payment->amount_paid,
                $this->paymentTypeLabel($payment->payment_type),
                $payment->isReversed() || $payment->payment_type === Payment::TYPE_REVERSAL ? 'Reversed' : 'Counted',
            ])->all(),
            'money_columns' => [4],
            'totals_row' => ['Total', '', '', '', (int) $counted->sum('amount_paid'), '', ''],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function sales(ReportPeriod $period): array
    {
        $sales = Sale::query()
            ->with(['customer', 'purchaseReturn'])
            ->whereDate('sale_date', '>=', $period->fromDate())
            ->whereDate('sale_date', '<=', $period->toDate())
            ->orderBy('sale_date')
            ->orderBy('id')
            ->get();

        return [
            'title' => self::reports()['sales'],
            'period' => $period,
            'records' => $sales,
            'headings' => ['Date', 'Customer', 'Item', 'Total', 'Advance', 'Remaining', 'Status', 'Return date', 'Refund amount', 'Refund status'],
            'rows' => $sales->map(fn (Sale $sale) => [
                Format::date($sale->sale_date),
                $sale->customer?->name,
                $sale->item_name,
                $sale->total_amount,
                $sale->advance_amount,
                $sale->remaining_amount,
                ucfirst($sale->status),
                Format::date($sale->purchaseReturn?->return_date),
                $sale->purchaseReturn?->refund_amount ?? 0,
                $sale->purchaseReturn?->refundStatusLabel() ?? '—',
            ])->all(),
            'money_columns' => [3, 4, 5, 8],
            'totals_row' => [
                'Total',
                '',
                '',
                (int) $sales->sum('total_amount'),
                (int) $sales->sum('advance_amount'),
                (int) $sales->sum('remaining_amount'),
                '',
                '',
                (int) $sales->sum(fn (Sale $sale) => $sale->purchaseReturn?->refund_amount ?? 0),
                '',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function upcoming(ReportPeriod $period): array
    {
        $rows = InstallmentSchedule::query()
            ->with(['sale.customer'])
            ->whereIn('status', [InstallmentSchedule::STATUS_PENDING, InstallmentSchedule::STATUS_PARTIAL])
            ->whereColumn('amount_paid', '<', 'amount_due')
            ->whereDate('due_date', '>=', $period->fromDate())
            ->whereDate('due_date', '<=', $period->toDate())
            ->whereHas('sale', fn (Builder $query) => $query->whereIn('status', [Sale::STATUS_ACTIVE, Sale::STATUS_DEFAULTED]))
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        $grouped = $rows->groupBy(fn (InstallmentSchedule $row) => $row->due_date->toDateString());

        return [
            'title' => self::reports()['upcoming'],
            'period' => $period,
            'records' => $rows,
            'grouped' => $grouped,
            'expected_total' => (int) $rows->sum(fn (InstallmentSchedule $row) => $row->remainingDue()),
            'headings' => ['Date', 'Khata number', 'Customer', 'Item', 'Installment'],
            'rows' => $rows->map(fn (InstallmentSchedule $row) => [
                Format::date($row->due_date),
                $row->sale?->customer?->khata_number,
                $row->sale?->customer?->name,
                $row->sale?->item_name,
                $row->remainingDue(),
            ])->all(),
            'money_columns' => [4],
            'totals_row' => ['Total', '', '', '', (int) $rows->sum(fn (InstallmentSchedule $row) => $row->remainingDue())],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function customerLedger(ReportPeriod $period, array $filters = []): array
    {
        $customerId = (int) ($filters['customer_id'] ?? 0);
        $customer = $customerId > 0
            ? Customer::query()->with(['guarantors', 'sales.purchaseReturn', 'payments.sale'])->find($customerId)
            : null;

        $rows = [];
        if ($customer) {
            $sales = $customer->sales
                ->filter(fn (Sale $sale) => $sale->sale_date->betweenIncluded($period->from, $period->to))
                ->sortBy('sale_date');

            foreach ($sales as $sale) {
                $advance = $customer->payments
                    ->first(fn (Payment $payment) => $payment->sale_id === $sale->id && $payment->payment_type === Payment::TYPE_ADVANCE);
                $rows[] = [
                    'date' => $sale->sale_date,
                    'event' => 'Purchase',
                    'item_name' => $sale->item_name,
                    'total_amount' => $sale->total_amount,
                    'received' => $sale->advance_amount,
                    'receipt_number' => $advance?->receipt_number,
                    'balance' => $sale->total_amount - $sale->advance_amount,
                    'refund_amount' => 0,
                    'reason' => '',
                    'refund_status' => '',
                    'reversed' => false,
                ];

                if ($sale->purchaseReturn && $sale->purchaseReturn->return_date->betweenIncluded($period->from, $period->to)) {
                    $rows[] = [
                        'date' => $sale->purchaseReturn->return_date,
                        'event' => 'Return',
                        'item_name' => $sale->item_name,
                        'total_amount' => $sale->purchaseReturn->original_total,
                        'received' => 0,
                        'receipt_number' => 'RETURN',
                        'balance' => 0,
                        'refund_amount' => $sale->purchaseReturn->refund_amount,
                        'reason' => $sale->purchaseReturn->reason,
                        'refund_status' => $sale->purchaseReturn->refundStatusLabel(),
                        'purchase_return' => $sale->purchaseReturn,
                        'reversed' => false,
                    ];
                }
            }

            $payments = $customer->payments
                ->filter(fn (Payment $payment) => $payment->payment_type !== Payment::TYPE_ADVANCE)
                ->filter(fn (Payment $payment) => $payment->payment_date->betweenIncluded($period->from, $period->to))
                ->sortBy([['payment_date', 'asc'], ['id', 'asc']]);

            foreach ($payments as $payment) {
                $rows[] = [
                    'date' => $payment->payment_date,
                    'event' => 'Payment',
                    'item_name' => $payment->sale?->item_name,
                    'total_amount' => $payment->sale?->total_amount,
                    'received' => $payment->amount_paid,
                    'receipt_number' => $payment->receipt_number,
                    'balance' => $payment->balance_after,
                    'refund_amount' => 0,
                    'reason' => '',
                    'refund_status' => '',
                    'reversed' => $payment->isReversed() || $payment->payment_type === Payment::TYPE_REVERSAL,
                ];
            }

            usort($rows, function (array $left, array $right) {
                return [$left['date']?->toDateString(), $left['receipt_number']] <=> [$right['date']?->toDateString(), $right['receipt_number']];
            });
        }

        return [
            'title' => self::reports()['customer'],
            'period' => $period,
            'customer' => $customer,
            'customers' => Customer::query()->orderBy('khata_number')->get(['id', 'khata_number', 'name', 'phone']),
            'ledger' => $rows,
            'headings' => ['Date', 'Event', 'Item', 'Total', 'Received', 'Receipt', 'Balance', 'Refund', 'Return reason', 'Refund status'],
            'rows' => array_map(fn (array $row) => [
                Format::date($row['date']),
                $row['event'],
                $row['item_name'],
                $row['total_amount'],
                $row['received'],
                $row['receipt_number'],
                $row['balance'],
                $row['refund_amount'],
                $row['reason'],
                $row['refund_status'],
            ], $rows),
            'money_columns' => [3, 4, 6, 7],
            'totals_row' => null,
        ];
    }

    public function fileName(string $report, ReportPeriod $period, string $extension): string
    {
        return $report.'_'.$period->fromDate().'_to_'.$period->toDate().'.'.$extension;
    }

    private function periodPayments(ReportPeriod $period): Builder
    {
        return Payment::query()
            ->whereDate('payment_date', '>=', $period->fromDate())
            ->whereDate('payment_date', '<=', $period->toDate())
            ->whereNull('reversed_at')
            ->where('payment_type', '!=', Payment::TYPE_REVERSAL);
    }

    private function outstandingAt(string $asOf): int
    {
        $sales = Sale::query()
            ->whereDate('sale_date', '<=', $asOf)
            ->with('purchaseReturn')
            ->get(['id', 'total_amount', 'sale_date']);

        $paid = Payment::query()
            ->whereIn('sale_id', $sales->pluck('id'))
            ->whereDate('payment_date', '<=', $asOf)
            ->whereNull('reversed_at')
            ->whereIn('payment_type', [Payment::TYPE_ADVANCE, Payment::TYPE_INSTALLMENT])
            ->selectRaw('sale_id, SUM(amount_paid) as paid_total')
            ->groupBy('sale_id')
            ->pluck('paid_total', 'sale_id');

        return (int) $sales->sum(function (Sale $sale) use ($paid) {
            if ($sale->purchaseReturn && $sale->purchaseReturn->return_date->lte($asOf)) {
                return 0;
            }

            return max(0, (int) $sale->total_amount - (int) ($paid[$sale->id] ?? 0));
        });
    }

    private function paymentTypeLabel(string $type): string
    {
        return match ($type) {
            Payment::TYPE_ADVANCE => 'Advance',
            Payment::TYPE_INSTALLMENT => 'Installment',
            Payment::TYPE_PENALTY => 'Penalty',
            Payment::TYPE_REVERSAL => 'Reversal',
            default => 'Other',
        };
    }
}

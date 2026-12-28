<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\InstallmentSchedule;
use App\Models\Payment;
use App\Models\Sale;
use App\Support\Format;
use App\Support\WhatsApp;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardService
{
    public const DEFAULT_UPCOMING_DAYS = 7;

    /**
     * @return list<int>
     */
    public static function upcomingDayOptions(): array
    {
        return [3, 7, 15, 30];
    }

    /**
     * @return array<string, int>
     */
    public function summary(): array
    {
        $today = $this->today();
        $dueToday = $this->openSchedules()->whereDate('due_date', $today->toDateString());
        $overdue = $this->overdueSchedules($today);

        return [
            'total_customers' => Customer::query()->count(),
            'active_customers' => Customer::query()
                ->whereHas('sales', fn (Builder $query) => $query->whereIn('status', [Sale::STATUS_ACTIVE, Sale::STATUS_DEFAULTED]))
                ->count(),
            'active_sales' => Sale::query()->where('status', Sale::STATUS_ACTIVE)->count(),
            'outstanding' => (int) Sale::query()
                ->whereIn('status', [Sale::STATUS_ACTIVE, Sale::STATUS_DEFAULTED])
                ->sum('remaining_amount'),
            'received_today' => $this->moneyReceived($today->toDateString(), $today->toDateString()),
            'received_month' => $this->moneyReceived($today->copy()->startOfMonth()->toDateString(), $today->toDateString()),
            'due_today_count' => (clone $dueToday)->count(),
            'due_today_amount' => $this->remainingSum($dueToday),
            'overdue_count' => (clone $overdue)->count(),
            'overdue_amount' => $this->remainingSum($overdue),
            'overdue_customers' => (int) Sale::query()
                ->whereIn('id', (clone $overdue)->select('sale_id'))
                ->distinct()
                ->count('customer_id'),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function dueToday(): Collection
    {
        $today = $this->today();

        return $this->openSchedules()
            ->with(['sale.customer'])
            ->whereDate('due_date', $today->toDateString())
            ->orderBy('sale_id')
            ->orderBy('installment_number')
            ->get()
            ->map(fn (InstallmentSchedule $row) => $this->installmentRow($row, $today));
    }

    /**
     * One row per sale, longest overdue first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function overdueSales(): Collection
    {
        $today = $this->today();

        $groups = $this->overdueSchedules($today)
            ->select('sale_id')
            ->selectRaw('COUNT(*) as late_count')
            ->selectRaw('SUM(amount_due - amount_paid) as overdue_amount')
            ->selectRaw('MIN(due_date) as oldest_due_date')
            ->groupBy('sale_id')
            ->orderBy('oldest_due_date')
            ->get();

        $sales = Sale::query()
            ->with('customer')
            ->whereIn('id', $groups->pluck('sale_id'))
            ->get()
            ->keyBy('id');

        return $groups->map(function (InstallmentSchedule $group) use ($sales, $today) {
            $sale = $sales->get($group->sale_id);
            $oldest = $group->oldest_due_date;
            $daysLate = $oldest ? $today->diffInDays($oldest, false) * -1 : 0;
            $amount = (int) $group->overdue_amount;
            $customer = $sale?->customer;

            return [
                'sale' => $sale,
                'customer' => $customer,
                'customer_name' => $customer?->name,
                'phone' => $customer?->phone,
                'item_name' => $sale?->item_name,
                'days_late' => (int) $daysLate,
                'late_count' => (int) $group->late_count,
                'overdue_amount' => $amount,
                'oldest_due_date' => $oldest,
                'can_mark_defaulted' => $sale ? $this->canMarkDefaulted($sale, (int) $daysLate) : false,
                'whatsapp_url' => $customer
                    ? WhatsApp::reminderUrl($customer->phone, $customer->name, $amount, Format::date($oldest))
                    : null,
            ];
        })->filter(fn (array $row) => $row['sale'] !== null)->values();
    }

    /**
     * @return Collection<string, Collection<int, array<string, mixed>>>
     */
    public function upcoming(int $days): Collection
    {
        $today = $this->today();
        $until = $today->copy()->addDays($days);

        return $this->openSchedules()
            ->with(['sale.customer'])
            ->whereDate('due_date', '>', $today->toDateString())
            ->whereDate('due_date', '<=', $until->toDateString())
            ->orderBy('due_date')
            ->orderBy('sale_id')
            ->get()
            ->map(fn (InstallmentSchedule $row) => $this->installmentRow($row, $today))
            ->groupBy(fn (array $row) => $row['due_date']->toDateString());
    }

    /**
     * @return array{count: int, items: Collection<int, array<string, mixed>>}
     */
    public function alertBell(): array
    {
        $summary = $this->summary();
        $overdue = $this->overdueSales()->take(10);
        $dueToday = $this->dueToday();

        $items = $overdue->map(fn (array $row) => [
            'label' => $row['customer_name'].' — '.$row['item_name'],
            'detail' => $row['days_late'].' days late — '.Format::money($row['overdue_amount']),
            'url' => route('dashboard').'#overdue',
            'late' => true,
        ])->concat($dueToday->map(fn (array $row) => [
            'label' => $row['customer_name'].' — '.$row['item_name'],
            'detail' => 'Due today — '.Format::money($row['amount']),
            'url' => route('dashboard').'#due-today',
            'late' => false,
        ]))->take(10)->values();

        return [
            'count' => $summary['due_today_count'] + $summary['overdue_count'],
            'items' => $items,
        ];
    }

    public function canMarkDefaulted(Sale $sale, ?int $daysLate = null): bool
    {
        if ($sale->status !== Sale::STATUS_ACTIVE) {
            return false;
        }

        $daysLate ??= $this->daysLateForSale($sale);

        return $daysLate > 90;
    }

    public function daysLateForSale(Sale $sale): int
    {
        $oldest = $this->overdueSchedules($this->today())
            ->where('sale_id', $sale->id)
            ->min('due_date');

        if (! $oldest) {
            return 0;
        }

        return (int) $this->today()->diffInDays($oldest, false) * -1;
    }

    /**
     * @return Collection<int, Payment>
     */
    public function recentPayments(int $limit = 8): Collection
    {
        return Payment::query()
            ->with(['customer', 'sale'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Sale>
     */
    public function recentSales(int $limit = 8): Collection
    {
        return Sale::query()
            ->with('customer')
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function upcomingDays(mixed $days): int
    {
        $days = (int) $days;

        return in_array($days, self::upcomingDayOptions(), true)
            ? $days
            : self::DEFAULT_UPCOMING_DAYS;
    }

    private function today(): CarbonInterface
    {
        return now()->startOfDay();
    }

    private function openSchedules(): Builder
    {
        return InstallmentSchedule::query()
            ->whereIn('status', [InstallmentSchedule::STATUS_PENDING, InstallmentSchedule::STATUS_PARTIAL])
            ->whereColumn('amount_paid', '<', 'amount_due')
            ->whereHas('sale', function (Builder $query) {
                $query->whereIn('status', [Sale::STATUS_ACTIVE, Sale::STATUS_DEFAULTED]);
            });
    }

    private function overdueSchedules(CarbonInterface $today): Builder
    {
        return $this->openSchedules()->whereDate('due_date', '<', $today->toDateString());
    }

    private function remainingSum(Builder $query): int
    {
        return (int) (clone $query)->selectRaw('SUM(amount_due - amount_paid) as remaining_total')->value('remaining_total');
    }

    private function moneyReceived(string $from, string $to): int
    {
        return (int) Payment::query()
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to)
            ->whereNull('reversed_at')
            ->where('payment_type', '!=', Payment::TYPE_REVERSAL)
            ->sum('amount_paid');
    }

    /**
     * @return array<string, mixed>
     */
    private function installmentRow(InstallmentSchedule $row, CarbonInterface $today): array
    {
        $customer = $row->sale?->customer;
        $amount = $row->remainingDue();

        return [
            'schedule' => $row,
            'sale' => $row->sale,
            'customer' => $customer,
            'customer_name' => $customer?->name,
            'phone' => $customer?->phone,
            'item_name' => $row->sale?->item_name,
            'amount' => $amount,
            'due_date' => $row->due_date,
            'days_late' => $row->due_date->lt($today) ? (int) $today->diffInDays($row->due_date, false) * -1 : 0,
            'whatsapp_url' => $customer
                ? WhatsApp::reminderUrl($customer->phone, $customer->name, $amount, Format::date($row->due_date))
                : null,
        ];
    }
}

<?php

namespace App\Models;

use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

#[Fillable([
    'customer_id',
    'guarantor_id',
    'sale_date',
    'item_name',
    'engine_chassis_number',
    'total_amount',
    'advance_amount',
    'remaining_amount',
    'installment_amount',
    'number_of_installments',
    'first_due_date',
    'due_day_of_month',
    'late_penalty_percent',
    'status',
    'notes',
])]
class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_DEFAULTED = 'defaulted';

    public const STATUS_RETURNED = 'returned';

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'first_due_date' => 'date',
            'total_amount' => 'integer',
            'advance_amount' => 'integer',
            'remaining_amount' => 'integer',
            'installment_amount' => 'integer',
            'number_of_installments' => 'integer',
            'due_day_of_month' => 'integer',
            'late_penalty_percent' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function guarantor(): BelongsTo
    {
        return $this->belongsTo(Guarantor::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function installmentSchedules(): HasMany
    {
        return $this->hasMany(InstallmentSchedule::class)->orderBy('installment_number');
    }

    public function purchaseReturn(): HasOne
    {
        return $this->hasOne(PurchaseReturn::class);
    }

    public function installmentScheduleChanges(): HasMany
    {
        return $this->hasMany(InstallmentScheduleChange::class)->latest();
    }

    /**
     * Amount already applied to the sale price (advance + installments).
     */
    public function paidAmount(): int
    {
        if ($this->relationLoaded('purchaseReturn') && $this->purchaseReturn) {
            return (int) $this->purchaseReturn->original_paid_amount;
        }

        if ($this->purchaseReturn()->exists()) {
            return (int) $this->purchaseReturn()->value('original_paid_amount');
        }

        return (int) $this->total_amount - (int) $this->remaining_amount;
    }

    /**
     * Rebuild payment-date allocation from existing payment history.
     *
     * @return array<int, list<string>>
     */
    public function paymentDatesByInstallment(): array
    {
        return collect($this->paymentAllocationsByInstallment())
            ->map(fn (array $allocations) => array_column($allocations, 'date'))
            ->all();
    }

    /**
     * Rebuild payment allocation details from existing payment history.
     *
     * @return array<int, list<array{date: string, receipt_number: string, amount: int}>>
     */
    public function paymentAllocationsByInstallment(): array
    {
        $schedules = $this->relationLoaded('installmentSchedules')
            ? $this->installmentSchedules
            : $this->installmentSchedules()->orderBy('installment_number')->get();
        $payments = $this->relationLoaded('payments')
            ? $this->payments
            : $this->payments()->get();

        $remaining = $schedules->mapWithKeys(
            fn (InstallmentSchedule $row) => [$row->id => (int) $row->amount_due]
        );
        $allocations = [];

        /** @var Collection<int, Payment> $payments */
        $payments
            ->filter(fn (Payment $payment) => $payment->payment_type === Payment::TYPE_INSTALLMENT
                && ! $payment->isReversed())
            ->sortBy(fn (Payment $payment) => [
                $payment->payment_date->toDateString(),
                $payment->id,
            ])
            ->each(function (Payment $payment) use ($schedules, $remaining, &$allocations) {
                $left = (int) $payment->amount_paid;

                foreach ($schedules as $row) {
                    if ($left <= 0) {
                        break;
                    }

                    $need = (int) ($remaining[$row->id] ?? 0);
                    if ($need <= 0) {
                        continue;
                    }

                    $apply = min($left, $need);
                    $remaining[$row->id] = $need - $apply;
                    $allocations[$row->id][] = [
                        'date' => $payment->payment_date->toDateString(),
                        'receipt_number' => $payment->receipt_number,
                        'amount' => $apply,
                    ];
                    $left -= $apply;
                }
            });

        return $allocations;
    }

    /**
     * Advance payments actually received for this sale, leaving out reversed ones.
     *
     * @return Collection<int, Payment>
     */
    public function receivedAdvancePayments(): Collection
    {
        $payments = $this->relationLoaded('payments')
            ? $this->payments
            : $this->payments()->get();

        return $payments
            ->filter(fn (Payment $payment) => $payment->payment_type === Payment::TYPE_ADVANCE
                && ! $payment->isReversed())
            ->sortBy('id')
            ->values();
    }

    /**
     * Card totals: the received advance plus all regular installments.
     *
     * @return array{amount: int, payment_amount: int}
     */
    public function installmentCardTotals(): array
    {
        $schedules = $this->relationLoaded('installmentSchedules')
            ? $this->installmentSchedules
            : $this->installmentSchedules()->get();
        $allocations = $this->paymentAllocationsByInstallment();
        $advancePayments = $this->receivedAdvancePayments();
        $advanceAmount = $advancePayments->isNotEmpty() ? (int) $this->advance_amount : 0;

        return [
            'amount' => $advanceAmount + (int) $schedules->sum('amount_due'),
            'payment_amount' => (int) $advancePayments->sum('amount_paid') + (int) collect($allocations)
                ->flatten(1)
                ->sum('amount'),
        ];
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isReturned(): bool
    {
        return $this->status === self::STATUS_RETURNED;
    }
}

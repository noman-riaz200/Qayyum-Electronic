<?php

namespace App\Services;

use App\Models\InstallmentSchedule;
use App\Models\Payment;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private ReceiptNumberService $receipts) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function take(array $data): Payment
    {
        return DB::transaction(function () use ($data) {
            $sale = Sale::query()->whereKey($data['sale_id'])->lockForUpdate()->firstOrFail();
            $amount = (int) $data['amount_paid'];
            $type = $data['payment_type'];
            $reducesBalance = $type === Payment::TYPE_INSTALLMENT;

            if ($reducesBalance && $amount > (int) $sale->remaining_amount) {
                throw ValidationException::withMessages([
                    'amount_paid' => 'The amount received cannot be more than the remaining balance.',
                ]);
            }

            $balanceAfter = $reducesBalance
                ? ((int) $sale->remaining_amount - $amount)
                : (int) $sale->remaining_amount;

            $payment = Payment::query()->create([
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'payment_date' => $data['payment_date'],
                'receipt_number' => $this->receipts->next(),
                'amount_paid' => $amount,
                'balance_after' => $balanceAfter,
                'payment_type' => $type,
                'payment_method' => $data['payment_method'] ?? Payment::METHOD_CASH,
                'transaction_id' => $data['transaction_id'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($reducesBalance) {
                $this->applyToSchedule($sale, $amount);
                $sale->remaining_amount = $balanceAfter;
                if ($balanceAfter === 0) {
                    $sale->status = Sale::STATUS_COMPLETED;
                }
                $sale->save();
            }

            return $payment;
        });
    }

    public function reverse(Payment $payment, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $reason) {
            $sale = Sale::query()->whereKey($payment->sale_id)->lockForUpdate()->firstOrFail();
            $payment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->reversed_at || $payment->payment_type === Payment::TYPE_REVERSAL) {
                throw ValidationException::withMessages([
                    'reason' => 'This payment has already been reversed.',
                ]);
            }

            $payment->update([
                'reversed_at' => now(),
                'reversal_reason' => $reason,
            ]);

            $this->rebuildSale($sale);

            $sale->refresh();

            return Payment::query()->create([
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'payment_date' => now()->toDateString(),
                'receipt_number' => $this->receipts->next(),
                'amount_paid' => $payment->amount_paid,
                'balance_after' => $sale->remaining_amount,
                'payment_type' => Payment::TYPE_REVERSAL,
                'notes' => $reason,
                'reverses_payment_id' => $payment->id,
            ]);
        });
    }

    public function applyToSchedule(Sale $sale, int $amount): void
    {
        $left = $amount;
        $rows = $sale->installmentSchedules()
            ->whereIn('status', [InstallmentSchedule::STATUS_PENDING, InstallmentSchedule::STATUS_PARTIAL])
            ->orderBy('installment_number')
            ->lockForUpdate()
            ->get();

        foreach ($rows as $row) {
            if ($left <= 0) {
                break;
            }

            $need = $row->remainingDue();
            if ($need <= 0) {
                continue;
            }

            $apply = min($left, $need);
            $paid = (int) $row->amount_paid + $apply;
            $row->amount_paid = $paid;
            $row->status = $paid >= (int) $row->amount_due
                ? InstallmentSchedule::STATUS_PAID
                : InstallmentSchedule::STATUS_PARTIAL;
            $row->save();
            $left -= $apply;
        }
    }

    public function rebuildSale(Sale $sale): void
    {
        $installmentPaid = (int) $sale->payments()
            ->whereNull('reversed_at')
            ->where('payment_type', Payment::TYPE_INSTALLMENT)
            ->sum('amount_paid');

        $advance = (int) $sale->advance_amount;
        $remaining = max(0, (int) $sale->total_amount - $advance - $installmentPaid);

        $sale->installmentSchedules()->update([
            'amount_paid' => 0,
            'status' => InstallmentSchedule::STATUS_PENDING,
        ]);

        $payments = $sale->payments()
            ->whereNull('reversed_at')
            ->where('payment_type', Payment::TYPE_INSTALLMENT)
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();

        foreach ($payments as $paid) {
            $this->applyToSchedule($sale, (int) $paid->amount_paid);
        }

        $sale->remaining_amount = $remaining;
        if ($remaining === 0) {
            $sale->status = Sale::STATUS_COMPLETED;
        } elseif ($sale->status === Sale::STATUS_COMPLETED) {
            $sale->status = Sale::STATUS_ACTIVE;
        }
        $sale->save();
    }

    public function suggestedPenalty(Sale $sale): int
    {
        $overdue = (int) $sale->installmentSchedules
            ->filter(fn (InstallmentSchedule $row) => $row->due_date->lt(now()->startOfDay()) && ! $row->isFullyPaid())
            ->sum(fn (InstallmentSchedule $row) => $row->remainingDue());

        return (int) round($overdue * ((int) $sale->late_penalty_percent) / 100);
    }
}

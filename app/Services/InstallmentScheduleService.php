<?php

namespace App\Services;

use App\Models\InstallmentSchedule;
use App\Models\InstallmentScheduleChange;
use App\Models\Sale;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InstallmentScheduleService
{
    /**
     * Build due dates and amounts for a sale. The last installment takes any leftover.
     *
     * @return array<int, array{installment_number: int, due_date: string, amount_due: int}>
     */
    public function build(int $remaining, int $count, int $installmentAmount, CarbonInterface $firstDue, int $dueDay): array
    {
        $rows = [];
        $allocated = 0;

        for ($number = 1; $number <= $count; $number++) {
            $amount = $number === $count ? ($remaining - $allocated) : $installmentAmount;
            $allocated += $amount;

            $rows[] = [
                'installment_number' => $number,
                'due_date' => $this->dueDate($firstDue, $number, $dueDay)->toDateString(),
                'amount_due' => $amount,
            ];
        }

        return $rows;
    }

    public function generateForSale(Sale $sale): void
    {
        $rows = $this->build(
            (int) $sale->remaining_amount,
            (int) $sale->number_of_installments,
            (int) $sale->installment_amount,
            $sale->first_due_date,
            (int) $sale->due_day_of_month
        );

        foreach ($rows as $row) {
            InstallmentSchedule::query()->create([
                'sale_id' => $sale->id,
                'installment_number' => $row['installment_number'],
                'due_date' => $row['due_date'],
                'amount_due' => $row['amount_due'],
                'amount_paid' => 0,
                'status' => InstallmentSchedule::STATUS_PENDING,
            ]);
        }
    }

    public function reschedule(Sale $sale, int $newRemainingCount, string $note): InstallmentScheduleChange
    {
        return DB::transaction(function () use ($sale, $newRemainingCount, $note) {
            $sale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $sale->load('customer');

            if ($sale->status !== Sale::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'remaining_installment_count' => 'Only an active installment plan can be rescheduled.',
                ]);
            }

            $remainingBalance = (int) $sale->remaining_amount;
            if ($remainingBalance <= 0) {
                throw ValidationException::withMessages([
                    'remaining_installment_count' => 'This plan has no remaining balance.',
                ]);
            }

            $rows = $sale->installmentSchedules()
                ->orderBy('installment_number')
                ->lockForUpdate()
                ->get();
            $paidRows = $rows->filter(fn (InstallmentSchedule $row) => $row->isFullyPaid());
            $unpaidRows = $rows->reject(fn (InstallmentSchedule $row) => $row->isFullyPaid());
            $oldRemainingCount = $unpaidRows->count();

            if ($oldRemainingCount === 0) {
                throw ValidationException::withMessages([
                    'remaining_installment_count' => 'This plan has no remaining installments.',
                ]);
            }

            if ($newRemainingCount === $oldRemainingCount) {
                throw ValidationException::withMessages([
                    'remaining_installment_count' => 'Choose a different remaining installment count.',
                ]);
            }

            if ($newRemainingCount > $remainingBalance) {
                throw ValidationException::withMessages([
                    'remaining_installment_count' => 'The remaining installment count cannot exceed the remaining balance.',
                ]);
            }

            $oldInstallmentAmount = (int) $sale->installment_amount;
            $newInstallmentAmount = intdiv(
                $remainingBalance + $newRemainingCount - 1,
                $newRemainingCount
            );
            $paidInstallmentsPreserved = $paidRows->count();
            $partialPaidAmount = (int) $unpaidRows
                ->filter(fn (InstallmentSchedule $row) => $row->status === InstallmentSchedule::STATUS_PARTIAL)
                ->sum('amount_paid');
            $firstDueDate = $unpaidRows->first()?->due_date ?? $sale->first_due_date;

            $sale->installmentSchedules()
                ->whereIn('status', [InstallmentSchedule::STATUS_PENDING, InstallmentSchedule::STATUS_PARTIAL])
                ->delete();

            $built = $this->build(
                $remainingBalance,
                $newRemainingCount,
                $newInstallmentAmount,
                $firstDueDate,
                (int) $sale->due_day_of_month
            );

            foreach ($built as $index => $row) {
                $isFirst = $index === 0;
                $amountPaid = $isFirst ? $partialPaidAmount : 0;

                InstallmentSchedule::query()->create([
                    'sale_id' => $sale->id,
                    'installment_number' => $paidInstallmentsPreserved + $row['installment_number'],
                    'due_date' => $row['due_date'],
                    'amount_due' => $row['amount_due'] + $amountPaid,
                    'amount_paid' => $amountPaid,
                    'status' => $amountPaid > 0
                        ? InstallmentSchedule::STATUS_PARTIAL
                        : InstallmentSchedule::STATUS_PENDING,
                ]);
            }

            $sale->update([
                'number_of_installments' => $paidInstallmentsPreserved + $newRemainingCount,
                'installment_amount' => $newInstallmentAmount,
                'first_due_date' => $firstDueDate,
            ]);

            return InstallmentScheduleChange::query()->create([
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'customer_name' => $sale->customer?->name,
                'user_id' => Auth::id(),
                'old_remaining_count' => $oldRemainingCount,
                'new_remaining_count' => $newRemainingCount,
                'old_installment_amount' => $oldInstallmentAmount,
                'new_installment_amount' => $newInstallmentAmount,
                'remaining_balance' => $remainingBalance,
                'paid_installments_preserved' => $paidInstallmentsPreserved,
                'note' => $note,
            ]);
        });
    }

    /**
     * Keep the due day, or use the last day when the month is shorter.
     */
    public function dueDate(CarbonInterface $firstDue, int $installmentNumber, int $dueDay): Carbon
    {
        $date = Carbon::parse($firstDue)->startOfMonth()->addMonths($installmentNumber - 1);
        $day = min($dueDay, $date->daysInMonth);

        return $date->day($day);
    }
}

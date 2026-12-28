<?php

namespace App\Services;

use App\Models\InstallmentSchedule;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseReturnService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Sale $sale, array $data): PurchaseReturn
    {
        return DB::transaction(function () use ($sale, $data) {
            $sale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($sale->status === Sale::STATUS_RETURNED || $sale->purchaseReturn()->exists()) {
                throw ValidationException::withMessages([
                    'sale_id' => 'This purchase has already been returned.',
                ]);
            }

            $originalPaidAmount = $sale->paidAmount();
            $outstandingBeforeReturn = (int) $sale->remaining_amount;
            $refundAmount = $originalPaidAmount;
            $refundStatus = $refundAmount === 0
                ? PurchaseReturn::REFUND_NOT_APPLICABLE
                : $data['refund_status'];

            if ($refundAmount > 0 && $data['refund_status'] === PurchaseReturn::REFUND_NOT_APPLICABLE) {
                throw ValidationException::withMessages([
                    'refund_status' => 'A refund is required when the customer has made a payment.',
                ]);
            }

            $purchaseReturn = PurchaseReturn::query()->create([
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'user_id' => Auth::id(),
                'return_date' => $data['return_date'],
                'reason' => $data['reason'],
                'original_total' => $sale->total_amount,
                'original_paid_amount' => $originalPaidAmount,
                'outstanding_before_return' => $outstandingBeforeReturn,
                'refund_amount' => $refundAmount,
                'refund_status' => $refundStatus,
                'refund_paid_at' => $refundStatus === PurchaseReturn::REFUND_PAID
                    ? $data['return_date']
                    : null,
            ]);

            $sale->update([
                'remaining_amount' => 0,
                'status' => Sale::STATUS_RETURNED,
            ]);
            $sale->installmentSchedules()->update([
                'status' => InstallmentSchedule::STATUS_RETURNED,
            ]);

            return $purchaseReturn;
        });
    }

    /**
     * Update a pending refund. Only the status and the paid time can change.
     */
    public function updateRefundStatus(PurchaseReturn $purchaseReturn, string $refundStatus): PurchaseReturn
    {
        return DB::transaction(function () use ($purchaseReturn, $refundStatus) {
            $purchaseReturn = PurchaseReturn::query()->whereKey($purchaseReturn->id)->lockForUpdate()->firstOrFail();

            if (! $purchaseReturn->isRefundPending()) {
                throw ValidationException::withMessages([
                    'refund_status' => 'Only a pending refund can be updated.',
                ]);
            }

            if ($refundStatus === PurchaseReturn::REFUND_PAID) {
                $purchaseReturn->update([
                    'refund_status' => PurchaseReturn::REFUND_PAID,
                    'refund_paid_at' => now(),
                ]);
            }

            return $purchaseReturn;
        });
    }
}

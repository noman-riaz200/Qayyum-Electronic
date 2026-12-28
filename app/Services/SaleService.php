<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\Payment;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(private InstallmentScheduleService $schedules) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            $customer = Customer::query()->findOrFail($data['customer_id']);
            $guarantor = $this->resolveGuarantor($customer, $data);

            $total = (int) $data['total_amount'];
            $advance = (int) $data['advance_amount'];
            $remaining = $total - $advance;
            $firstDue = Carbon::parse($data['first_due_date']);

            $sale = Sale::query()->create([
                'customer_id' => $customer->id,
                'guarantor_id' => $guarantor?->id,
                'sale_date' => $data['sale_date'],
                'item_name' => $data['item_name'],
                'engine_chassis_number' => $data['engine_chassis_number'] ?? null,
                'total_amount' => $total,
                'advance_amount' => $advance,
                'remaining_amount' => $remaining,
                'installment_amount' => (int) $data['installment_amount'],
                'number_of_installments' => (int) $data['number_of_installments'],
                'first_due_date' => $firstDue->toDateString(),
                'due_day_of_month' => (int) $firstDue->day,
                'late_penalty_percent' => (int) $data['late_penalty_percent'],
                'status' => $remaining === 0 ? Sale::STATUS_COMPLETED : Sale::STATUS_ACTIVE,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($advance > 0) {
                Payment::query()->create([
                    'sale_id' => $sale->id,
                    'customer_id' => $customer->id,
                    'payment_date' => $data['sale_date'],
                    'receipt_number' => app(ReceiptNumberService::class)->next(),
                    'amount_paid' => $advance,
                    'balance_after' => $remaining,
                    'payment_type' => Payment::TYPE_ADVANCE,
                    'notes' => 'Advance at sale',
                ]);
            }

            if ($remaining > 0) {
                $this->schedules->generateForSale($sale);
            }

            return $sale;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveGuarantor(Customer $customer, array $data): ?Guarantor
    {
        if (($data['guarantor_id'] ?? null) === 'new') {
            $guarantor = Guarantor::query()->create([
                'customer_id' => $customer->id,
                'name' => $data['new_guarantor_name'],
                'father_name' => $data['new_guarantor_father_name'] ?? null,
                'cnic' => $data['new_guarantor_cnic'] ?? null,
                'phone' => $data['new_guarantor_phone'],
                'address' => $data['new_guarantor_address'] ?? null,
                'occupation' => $data['new_guarantor_occupation'] ?? null,
                'work_address' => $data['new_guarantor_work_address'] ?? null,
            ]);
            $customer->guarantors()->syncWithoutDetaching([$guarantor->id]);

            return $guarantor;
        }

        if (! empty($data['guarantor_id'])) {
            $guarantor = Guarantor::query()->findOrFail($data['guarantor_id']);
            $customer->guarantors()->syncWithoutDetaching([$guarantor->id]);

            return $guarantor;
        }

        return $customer->guarantors()->first();
    }
}

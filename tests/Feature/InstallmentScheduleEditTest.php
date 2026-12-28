<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\InstallmentSchedule;
use App\Models\InstallmentScheduleChange;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\PaymentService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallmentScheduleEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_plan_recalculates_remaining_installments_without_paid_rows(): void
    {
        $sale = $this->makeSale();
        app(PaymentService::class)->take([
            'sale_id' => $sale->id,
            'payment_date' => '2026-06-10',
            'amount_paid' => 10000,
            'payment_type' => Payment::TYPE_INSTALLMENT,
            'notes' => null,
        ]);
        $paidRow = $sale->installmentSchedules()->where('installment_number', 1)->firstOrFail();

        $response = $this->put(route('sales.installment-schedule.update', $sale), [
            'remaining_installment_count' => 10,
            'note' => 'گاہک نے قسطوں کی مدت کم کرنے کی درخواست کی',
        ]);

        $response->assertRedirect(route('sales.show', $sale));
        $response->assertSessionHasNoErrors();

        $sale->refresh();
        $paidRow->refresh();
        $remainingRows = $sale->installmentSchedules()
            ->where('status', '!=', InstallmentSchedule::STATUS_PAID)
            ->orderBy('installment_number')
            ->get();

        $this->assertSame(110000, $sale->remaining_amount);
        $this->assertSame(11000, $sale->installment_amount);
        $this->assertSame(11, $sale->number_of_installments);
        $this->assertSame(10000, $paidRow->amount_due);
        $this->assertSame(10000, $paidRow->amount_paid);
        $this->assertSame(InstallmentSchedule::STATUS_PAID, $paidRow->status);
        $this->assertSame(10, $remainingRows->count());
        $this->assertSame(11000, (int) $remainingRows->first()->amount_due);
        $this->assertSame(110000, (int) $remainingRows->sum('amount_due'));
        $this->assertSame(110000, (int) $remainingRows->sum(fn (InstallmentSchedule $row) => $row->remainingDue()));
        $this->assertSame(11, $sale->installmentSchedules()->count());
        $this->assertSame('2026-08-01', $remainingRows->first()->due_date->toDateString());
        $this->assertSame('2026-09-01', $remainingRows->get(1)->due_date->toDateString());

        $change = InstallmentScheduleChange::query()->where('sale_id', $sale->id)->firstOrFail();
        $this->assertSame(11, $change->old_remaining_count);
        $this->assertSame(10, $change->new_remaining_count);
        $this->assertSame(1, $change->paid_installments_preserved);
        $this->assertSame(110000, $change->remaining_balance);
        $this->assertSame('گاہک نے قسطوں کی مدت کم کرنے کی درخواست کی', $change->note);
        $this->assertSame($sale->customer_id, $change->customer_id);
        $this->assertSame($sale->customer->name, $change->customer_name);
        $this->assertSame(1, Payment::query()->where('sale_id', $sale->id)->count());
        $this->assertSame(10000, Payment::query()->where('sale_id', $sale->id)->value('amount_paid'));
    }

    public function test_partial_schedule_preserves_paid_amount_when_recalculating(): void
    {
        $sale = $this->makeSale();
        app(PaymentService::class)->take([
            'sale_id' => $sale->id,
            'payment_date' => '2026-06-10',
            'amount_paid' => 5000,
            'payment_type' => Payment::TYPE_INSTALLMENT,
            'notes' => null,
        ]);

        $response = $this->put(route('sales.installment-schedule.update', $sale), [
            'remaining_installment_count' => 20,
            'note' => 'قسط کی رقم دوبارہ تقسیم کی گئی',
        ]);

        $response->assertRedirect(route('sales.show', $sale));
        $response->assertSessionHasNoErrors();

        $sale->refresh();
        $first = $sale->installmentSchedules()->where('installment_number', 1)->firstOrFail();
        $remaining = $sale->installmentSchedules()->orderBy('installment_number')->get();

        $this->assertSame(115000, $sale->remaining_amount);
        $this->assertSame(5750, $sale->installment_amount);
        $this->assertSame(20, $sale->number_of_installments);
        $this->assertSame(5000, $first->amount_paid);
        $this->assertSame(10750, $first->amount_due);
        $this->assertSame(InstallmentSchedule::STATUS_PARTIAL, $first->status);
        $this->assertSame(20, $remaining->count());
        $this->assertSame(115000, (int) $remaining->sum(fn (InstallmentSchedule $row) => $row->remainingDue()));
    }

    public function test_schedule_change_is_shown_on_sale_history(): void
    {
        $sale = $this->makeSale();

        $this->put(route('sales.installment-schedule.update', $sale), [
            'remaining_installment_count' => 24,
            'note' => 'گاہک نے 24 ماہ کی مدت منتخب کی',
        ])->assertSessionHasNoErrors();

        $response = $this->get(route('sales.show', $sale));

        $response->assertOk();
        $response->assertSee('data-schedule-edit', false);
        $response->assertSee('Confirm schedule change');
        $response->assertSee('Reason for change');
        $response->assertSee('Remaining schedule change history');
        $response->assertSee('12 → 24');
        $response->assertSee('گاہک نے 24 ماہ کی مدت منتخب کی');
    }

    public function test_schedule_change_requires_a_count_and_note(): void
    {
        $sale = $this->makeSale();

        $response = $this->from(route('sales.show', $sale))
            ->put(route('sales.installment-schedule.update', $sale), []);

        $response->assertRedirect(route('sales.show', $sale));
        $response->assertSessionHasErrors(['remaining_installment_count', 'note']);
        $this->assertSame(0, InstallmentScheduleChange::query()->count());
    }

    public function test_completed_and_returned_sales_cannot_be_rescheduled(): void
    {
        foreach ([Sale::STATUS_COMPLETED, Sale::STATUS_RETURNED] as $status) {
            $sale = $this->makeSale();
            $sale->update(['status' => $status]);

            $response = $this->from(route('sales.show', $sale))
                ->put(route('sales.installment-schedule.update', $sale), [
                    'remaining_installment_count' => 10,
                    'note' => 'غلط حالت',
                ]);

            $response->assertRedirect(route('sales.show', $sale));
            $response->assertSessionHasErrors('remaining_installment_count');
            $this->assertSame(0, InstallmentScheduleChange::query()->where('sale_id', $sale->id)->count());
        }
    }

    public function test_payment_processing_works_after_schedule_recalculation(): void
    {
        $sale = $this->makeSale();

        $this->put(route('sales.installment-schedule.update', $sale), [
            'remaining_installment_count' => 10,
            'note' => 'قسط کی مدت تبدیل کی گئی',
        ])->assertSessionHasNoErrors();

        $payment = app(PaymentService::class)->take([
            'sale_id' => $sale->id,
            'payment_date' => '2026-06-10',
            'amount_paid' => 12000,
            'payment_type' => Payment::TYPE_INSTALLMENT,
            'notes' => null,
        ]);

        $sale->refresh();
        $first = $sale->installmentSchedules()->where('installment_number', 1)->firstOrFail();

        $this->assertSame(108000, $sale->remaining_amount);
        $this->assertSame(12000, $first->amount_paid);
        $this->assertSame(InstallmentSchedule::STATUS_PAID, $first->status);
        $this->assertSame(12000, $payment->amount_paid);
        $this->assertSame(108000, $payment->balance_after);
    }

    public function test_non_divisible_balance_uses_rounded_amount_and_adjusted_final_installment(): void
    {
        $sale = $this->makeSale([
            'total_amount' => 120001,
            'number_of_installments' => 12,
            'installment_amount' => 10000,
        ]);

        $this->put(route('sales.installment-schedule.update', $sale), [
            'remaining_installment_count' => 10,
            'note' => 'قسطوں کی تعداد تبدیل کی گئی',
        ])->assertSessionHasNoErrors();

        $sale->refresh();
        $rows = $sale->installmentSchedules()->orderBy('installment_number')->get();

        $this->assertSame(12001, $sale->installment_amount);
        $this->assertSame(12001, $rows->first()->amount_due);
        $this->assertSame(11992, $rows->last()->amount_due);
        $this->assertSame(120001, (int) $rows->sum('amount_due'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeSale(array $overrides = []): Sale
    {
        Setting::query()->updateOrCreate(['key' => 'receipt_prefix'], ['value' => 'R-']);
        Setting::query()->updateOrCreate(['key' => 'default_penalty_percent'], ['value' => '20']);

        $customer = Customer::factory()->create();
        $guarantor = Guarantor::factory()->create(['customer_id' => $customer->id]);

        return app(SaleService::class)->create(array_merge([
            'customer_id' => $customer->id,
            'guarantor_id' => $guarantor->id,
            'sale_date' => '2026-06-01',
            'item_name' => 'فریج',
            'engine_chassis_number' => null,
            'total_amount' => 120000,
            'advance_amount' => 0,
            'number_of_installments' => 12,
            'installment_amount' => 10000,
            'first_due_date' => '2026-07-01',
            'late_penalty_percent' => 20,
            'notes' => null,
        ], $overrides));
    }
}

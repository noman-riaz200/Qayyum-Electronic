<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\InstallmentSchedule;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_installment_payment_marks_the_oldest_installment_paid(): void
    {
        $sale = $this->makeSale();

        $response = $this->post(route('payments.store'), $this->payload($sale, 10000));

        $payment = Payment::query()->where('payment_type', Payment::TYPE_INSTALLMENT)->first();
        $response->assertRedirect(route('payments.receipt', $payment));

        $sale->refresh();
        $first = $sale->installmentSchedules()->where('installment_number', 1)->first();

        $this->assertSame(20000, $sale->remaining_amount);
        $this->assertSame(InstallmentSchedule::STATUS_PAID, $first->status);
        $this->assertSame(10000, $first->amount_paid);
    }

    public function test_partial_payment_marks_installment_partial(): void
    {
        $sale = $this->makeSale();

        $this->post(route('payments.store'), $this->payload($sale, 4000))->assertRedirect();

        $sale->refresh();
        $first = $sale->installmentSchedules()->where('installment_number', 1)->first();

        $this->assertSame(26000, $sale->remaining_amount);
        $this->assertSame(InstallmentSchedule::STATUS_PARTIAL, $first->status);
        $this->assertSame(4000, $first->amount_paid);
    }

    public function test_overpayment_is_rejected(): void
    {
        $sale = $this->makeSale();

        $response = $this->from(route('payments.create', ['sale_id' => $sale->id]))
            ->post(route('payments.store'), $this->payload($sale, 30001));

        $response->assertRedirect(route('payments.create', ['sale_id' => $sale->id]));
        $response->assertSessionHasErrors('amount_paid');
        $this->assertSame(30000, $sale->fresh()->remaining_amount);
        $this->assertSame(0, Payment::query()->where('payment_type', Payment::TYPE_INSTALLMENT)->count());
    }

    public function test_payment_that_clears_balance_completes_the_sale(): void
    {
        $sale = $this->makeSale();

        $this->post(route('payments.store'), $this->payload($sale, 30000))->assertRedirect();

        $sale->refresh();
        $this->assertSame(0, $sale->remaining_amount);
        $this->assertSame(Sale::STATUS_COMPLETED, $sale->status);
        $this->assertSame(3, $sale->installmentSchedules()->where('status', InstallmentSchedule::STATUS_PAID)->count());
    }

    public function test_reversal_restores_balance_and_schedule(): void
    {
        $sale = $this->makeSale();
        $this->post(route('payments.store'), $this->payload($sale, 10000));
        $payment = Payment::query()->where('payment_type', Payment::TYPE_INSTALLMENT)->firstOrFail();

        $response = $this->post(route('payments.reverse', $payment), [
            'reason' => 'غلط رقم درج ہو گئی',
        ]);

        $response->assertRedirect(route('sales.payments', $sale));
        $sale->refresh();
        $first = $sale->installmentSchedules()->where('installment_number', 1)->first();

        $this->assertSame(30000, $sale->remaining_amount);
        $this->assertSame(Sale::STATUS_ACTIVE, $sale->status);
        $this->assertSame(InstallmentSchedule::STATUS_PENDING, $first->status);
        $this->assertSame(0, $first->amount_paid);
        $this->assertNotNull($payment->fresh()->reversed_at);
        $this->assertDatabaseHas('payments', [
            'payment_type' => Payment::TYPE_REVERSAL,
            'reverses_payment_id' => $payment->id,
        ]);
    }

    private function makeSale(bool $withSettings = true): Sale
    {
        if ($withSettings) {
            Setting::query()->create(['key' => 'receipt_prefix', 'value' => 'R-']);
            Setting::query()->create(['key' => 'default_penalty_percent', 'value' => '20']);
        }

        $customer = Customer::factory()->create();
        $guarantor = Guarantor::factory()->create(['customer_id' => $customer->id]);

        return app(SaleService::class)->create([
            'customer_id' => $customer->id,
            'guarantor_id' => $guarantor->id,
            'sale_date' => '2026-06-01',
            'item_name' => 'فریج',
            'engine_chassis_number' => null,
            'total_amount' => 40000,
            'advance_amount' => 10000,
            'number_of_installments' => 3,
            'installment_amount' => 10000,
            'first_due_date' => '2026-07-01',
            'late_penalty_percent' => 20,
            'notes' => null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Sale $sale, int $amount): array
    {
        return [
            'sale_id' => $sale->id,
            'payment_date' => now()->toDateString(),
            'amount_paid' => $amount,
            'payment_type' => Payment::TYPE_INSTALLMENT,
            'payment_method' => Payment::METHOD_CASH,
            'transaction_id' => null,
            'notes' => null,
        ];
    }
}

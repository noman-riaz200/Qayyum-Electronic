<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\InstallmentSchedule;
use App\Models\Payment;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\PaymentService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseReturnTest extends TestCase
{
    use RefreshDatabase;

    public function test_zero_payment_return_cancels_the_installment_obligation(): void
    {
        $sale = $this->makeSale(0);

        $response = $this->post(route('sales.returns.store', $sale), [
            'return_date' => '2026-06-15',
            'reason' => 'سامان خراب تھا',
            'refund_status' => PurchaseReturn::REFUND_NOT_APPLICABLE,
        ]);

        $response->assertRedirect(route('customers.show', $sale->customer));
        $response->assertSessionHasNoErrors();

        $purchaseReturn = PurchaseReturn::query()->where('sale_id', $sale->id)->firstOrFail();
        $sale->refresh();

        $this->assertSame(0, $purchaseReturn->original_paid_amount);
        $this->assertSame(40000, $purchaseReturn->outstanding_before_return);
        $this->assertSame(0, $purchaseReturn->refund_amount);
        $this->assertSame(PurchaseReturn::REFUND_NOT_APPLICABLE, $purchaseReturn->refund_status);
        $this->assertSame(0, $sale->remaining_amount);
        $this->assertSame(Sale::STATUS_RETURNED, $sale->status);
        $this->assertSame(0, $sale->paidAmount());
        $this->assertSame(4, InstallmentSchedule::query()->where('sale_id', $sale->id)
            ->where('status', InstallmentSchedule::STATUS_RETURNED)
            ->count());
        $this->assertSame(0, Payment::query()->where('sale_id', $sale->id)->count());
        $this->assertSame(0, $sale->customer->totalOutstandingBalance());
    }

    public function test_partial_payment_return_records_pending_refund_and_keeps_payment_history(): void
    {
        $sale = $this->makeSale(10000);
        app(PaymentService::class)->take([
            'sale_id' => $sale->id,
            'payment_date' => '2026-06-10',
            'amount_paid' => 10000,
            'payment_type' => Payment::TYPE_INSTALLMENT,
            'notes' => null,
        ]);

        $response = $this->post(route('sales.returns.store', $sale), [
            'return_date' => '2026-06-15',
            'reason' => 'سائیز مناسب نہیں تھی',
            'refund_status' => PurchaseReturn::REFUND_PENDING,
        ]);

        $response->assertRedirect(route('customers.show', $sale->customer));
        $response->assertSessionHasNoErrors();

        $purchaseReturn = PurchaseReturn::query()->where('sale_id', $sale->id)->firstOrFail();
        $sale->refresh();

        $this->assertSame(20000, $purchaseReturn->original_paid_amount);
        $this->assertSame(20000, $purchaseReturn->outstanding_before_return);
        $this->assertSame(20000, $purchaseReturn->refund_amount);
        $this->assertSame(PurchaseReturn::REFUND_PENDING, $purchaseReturn->refund_status);
        $this->assertNull($purchaseReturn->refund_paid_at);
        $this->assertSame(0, $sale->remaining_amount);
        $this->assertSame(Sale::STATUS_RETURNED, $sale->status);
        $this->assertSame(20000, $sale->paidAmount());
        $this->assertSame(2, Payment::query()->where('sale_id', $sale->id)->count());

        $profile = $this->get(route('customers.show', $sale->customer));
        $profile->assertOk();
        $profile->assertSee('Returned');
        $profile->assertSee('سائیز مناسب نہیں تھی');
        $profile->assertSee('Refund pending');

        $report = $this->get(route('reports.show', [
            'report' => 'sales',
            'preset' => 'custom',
            'from' => '2026-01-01',
            'to' => '2026-12-31',
        ]));
        $report->assertOk();
        $report->assertSee('Returned');
        $report->assertSee('Refund pending');
    }

    public function test_fully_paid_return_records_a_paid_refund(): void
    {
        $sale = $this->makeSale(10000);
        app(PaymentService::class)->take([
            'sale_id' => $sale->id,
            'payment_date' => '2026-06-10',
            'amount_paid' => 30000,
            'payment_type' => Payment::TYPE_INSTALLMENT,
            'notes' => null,
        ]);

        $response = $this->post(route('sales.returns.store', $sale), [
            'return_date' => '2026-06-15',
            'reason' => 'گاہک نے سامان واپس کر دیا',
            'refund_status' => PurchaseReturn::REFUND_PAID,
        ]);

        $response->assertRedirect(route('customers.show', $sale->customer));
        $response->assertSessionHasNoErrors();

        $purchaseReturn = PurchaseReturn::query()->where('sale_id', $sale->id)->firstOrFail();
        $sale->refresh();

        $this->assertSame(40000, $purchaseReturn->original_paid_amount);
        $this->assertSame(0, $purchaseReturn->outstanding_before_return);
        $this->assertSame(40000, $purchaseReturn->refund_amount);
        $this->assertSame(PurchaseReturn::REFUND_PAID, $purchaseReturn->refund_status);
        $this->assertSame('2026-06-15', $purchaseReturn->refund_paid_at?->toDateString());
        $this->assertSame(40000, $sale->paidAmount());
        $this->assertSame(2, Payment::query()->where('sale_id', $sale->id)->count());
        $this->assertSame(0, $sale->customer->totalOutstandingBalance());
    }

    public function test_same_purchase_cannot_be_returned_twice(): void
    {
        $sale = $this->makeSale(0);
        $payload = [
            'return_date' => '2026-06-15',
            'reason' => 'واپسی',
            'refund_status' => PurchaseReturn::REFUND_NOT_APPLICABLE,
        ];

        $this->post(route('sales.returns.store', $sale), $payload)
            ->assertSessionHasNoErrors();

        $response = $this->from(route('customers.show', $sale->customer))
            ->post(route('sales.returns.store', $sale), $payload);

        $response->assertRedirect(route('customers.show', $sale->customer));
        $response->assertSessionHasErrors('sale_id');
        $this->assertSame(1, PurchaseReturn::query()->where('sale_id', $sale->id)->count());
    }

    public function test_return_requires_a_date_reason_and_refund_status(): void
    {
        $sale = $this->makeSale(0);

        $response = $this->from(route('customers.show', $sale->customer))
            ->post(route('sales.returns.store', $sale), []);

        $response->assertRedirect(route('customers.show', $sale->customer));
        $response->assertSessionHasErrors(['return_date', 'reason', 'refund_status']);
        $this->assertSame(0, PurchaseReturn::query()->count());
    }

    private function makeSale(int $advance): Sale
    {
        Setting::query()->create(['key' => 'receipt_prefix', 'value' => 'R-']);
        Setting::query()->create(['key' => 'default_penalty_percent', 'value' => '20']);

        $customer = Customer::factory()->create();
        $guarantor = Guarantor::factory()->create(['customer_id' => $customer->id]);

        return app(SaleService::class)->create([
            'customer_id' => $customer->id,
            'guarantor_id' => $guarantor->id,
            'sale_date' => '2026-06-01',
            'item_name' => 'فریج',
            'engine_chassis_number' => null,
            'total_amount' => 40000,
            'advance_amount' => $advance,
            'number_of_installments' => 4,
            'installment_amount' => 10000,
            'first_due_date' => '2026-07-01',
            'late_penalty_percent' => 20,
            'notes' => null,
        ]);
    }
}

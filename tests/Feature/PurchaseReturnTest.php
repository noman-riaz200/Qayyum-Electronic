<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\InstallmentSchedule;
use App\Models\Payment;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\PaymentService;
use App\Services\PurchaseReturnService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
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

    public function test_pending_refund_can_be_marked_paid_without_changing_financial_records(): void
    {
        $purchaseReturn = $this->makeReturn(PurchaseReturn::REFUND_PENDING);
        $sale = $purchaseReturn->sale;
        $saleBefore = $sale->fresh()->getAttributes();
        $paymentsBefore = $sale->payments()->get()->toArray();
        $returnBefore = $purchaseReturn->fresh()->getAttributes();
        $profile = route('customers.show', $sale->customer);
        $this->travelTo('2026-06-20 15:45:30');

        $this->from($profile)
            ->put(route('purchase-returns.refund-status.update', $purchaseReturn), [
                'refund_status' => PurchaseReturn::REFUND_PAID,
                'refund_amount' => 1,
            ])
            ->assertRedirect($profile)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'The refund was marked as Refund Paid.');

        $purchaseReturn->refresh();
        $changeable = array_flip(['refund_status', 'refund_paid_at', 'updated_at']);
        $this->assertSame(PurchaseReturn::REFUND_PAID, $purchaseReturn->refund_status);
        $this->assertSame('2026-06-20 15:45:30', $purchaseReturn->refund_paid_at->toDateTimeString());
        $this->assertSame(array_diff_key($returnBefore, $changeable), array_diff_key($purchaseReturn->getAttributes(), $changeable));
        $this->assertSame($saleBefore, $sale->fresh()->getAttributes());
        $this->assertSame($paymentsBefore, $sale->payments()->get()->toArray());
        $this->assertDatabaseCount('purchase_returns', 1);
        $this->assertDatabaseHas('activity_logs', [
            'action' => ActivityLog::REFUND_PAID,
            'subject_id' => $purchaseReturn->id,
        ]);
    }

    public function test_keeping_a_refund_pending_records_no_payment_date(): void
    {
        $purchaseReturn = $this->makeReturn(PurchaseReturn::REFUND_PENDING);

        $this->put(route('purchase-returns.refund-status.update', $purchaseReturn), [
            'refund_status' => PurchaseReturn::REFUND_PENDING,
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $purchaseReturn->refresh();
        $this->assertSame(PurchaseReturn::REFUND_PENDING, $purchaseReturn->refund_status);
        $this->assertNull($purchaseReturn->refund_paid_at);
        $this->assertDatabaseMissing('activity_logs', ['action' => ActivityLog::REFUND_PAID]);
    }

    public function test_paid_refund_cannot_be_updated_again(): void
    {
        $purchaseReturn = $this->makeReturn(PurchaseReturn::REFUND_PAID);

        $this->put(route('purchase-returns.refund-status.update', $purchaseReturn), [
            'refund_status' => PurchaseReturn::REFUND_PENDING,
        ])->assertSessionHasErrors('refund_status');

        $purchaseReturn->refresh();
        $this->assertSame(PurchaseReturn::REFUND_PAID, $purchaseReturn->refund_status);
        $this->assertSame('2026-06-15', $purchaseReturn->refund_paid_at->toDateString());
    }

    #[TestWith([null])]
    #[TestWith([PurchaseReturn::REFUND_NOT_APPLICABLE])]
    public function test_refund_update_rejects_other_statuses(?string $refundStatus): void
    {
        $purchaseReturn = $this->makeReturn(PurchaseReturn::REFUND_PENDING);

        $this->put(route('purchase-returns.refund-status.update', $purchaseReturn), [
            'refund_status' => $refundStatus,
        ])->assertSessionHasErrors('refund_status');

        $this->assertSame(PurchaseReturn::REFUND_PENDING, $purchaseReturn->fresh()->refund_status);
    }

    public function test_guest_cannot_update_a_refund(): void
    {
        $purchaseReturn = $this->makeReturn(PurchaseReturn::REFUND_PENDING);
        auth()->logout();

        $this->put(route('purchase-returns.refund-status.update', $purchaseReturn), [
            'refund_status' => PurchaseReturn::REFUND_PAID,
        ])->assertRedirect(route('login'));

        $this->assertSame(PurchaseReturn::REFUND_PENDING, $purchaseReturn->fresh()->refund_status);
    }

    #[TestWith([PurchaseReturn::REFUND_PENDING, 10000, true])]
    #[TestWith([PurchaseReturn::REFUND_PAID, 10000, false])]
    #[TestWith([PurchaseReturn::REFUND_NOT_APPLICABLE, 0, false])]
    #[TestWith([null, 10000, false])]
    public function test_refund_update_button_shows_only_for_a_pending_refund(?string $refundStatus, int $advance, bool $isVisible): void
    {
        $sale = $refundStatus === null
            ? $this->makeSale($advance)
            : $this->makeReturn($refundStatus, $advance)->sale;
        $period = ['preset' => 'custom', 'from' => '2026-01-01', 'to' => '2026-12-31'];
        $assertion = $isVisible ? 'assertSee' : 'assertDontSee';

        foreach ([
            route('customers.show', $sale->customer),
            route('reports.show', ['report' => 'sales', ...$period]),
            route('reports.show', ['report' => 'customer', 'customer_id' => $sale->customer_id, ...$period]),
        ] as $url) {
            $this->get($url)->assertOk()->{$assertion}('data-refund-update', false);
        }

        foreach (['sales', 'customer'] as $report) {
            $this->get(route('reports.print', ['report' => $report, 'customer_id' => $sale->customer_id, ...$period]))
                ->assertOk()
                ->assertDontSee('data-refund-update', false);
        }
    }

    private function makeReturn(string $refundStatus, int $advance = 10000): PurchaseReturn
    {
        return app(PurchaseReturnService::class)->create($this->makeSale($advance), [
            'return_date' => '2026-06-15',
            'reason' => 'واپسی',
            'refund_status' => $refundStatus,
        ]);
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

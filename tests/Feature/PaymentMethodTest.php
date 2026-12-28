<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentMethodTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_payment_saves_without_a_transaction_id(): void
    {
        $sale = $this->makeSale();

        $response = $this->post(route('payments.store'), $this->payload($sale, [
            'payment_method' => Payment::METHOD_CASH,
            'transaction_id' => null,
        ]));

        $payment = Payment::query()
            ->where('payment_type', Payment::TYPE_INSTALLMENT)
            ->firstOrFail();
        $response->assertRedirect(route('payments.receipt', $payment));
        $response->assertSessionHasNoErrors();
        $this->assertSame(Payment::METHOD_CASH, $payment->payment_method);
        $this->assertNull($payment->transaction_id);
        $this->assertSame(20000, $sale->fresh()->remaining_amount);
    }

    public function test_non_cash_method_requires_a_transaction_id(): void
    {
        $sale = $this->makeSale();

        $response = $this->from(route('payments.create', ['sale_id' => $sale->id]))
            ->post(route('payments.store'), $this->payload($sale, [
                'payment_method' => Payment::METHOD_BANK_TRANSFER,
                'transaction_id' => '',
            ]));

        $response->assertRedirect(route('payments.create', ['sale_id' => $sale->id]));
        $response->assertSessionHasErrors('transaction_id');
        $this->assertSame(0, Payment::query()
            ->where('payment_type', Payment::TYPE_INSTALLMENT)
            ->count());
    }

    public function test_bank_transfer_saves_transaction_id_and_receipt_displays_it(): void
    {
        $sale = $this->makeSale();

        $response = $this->post(route('payments.store'), $this->payload($sale, [
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
            'transaction_id' => 'BANK-123456',
        ]));

        $payment = Payment::query()
            ->where('payment_type', Payment::TYPE_INSTALLMENT)
            ->firstOrFail();
        $response->assertRedirect(route('payments.receipt', $payment));
        $response->assertSessionHasNoErrors();
        $this->assertSame(Payment::METHOD_BANK_TRANSFER, $payment->payment_method);
        $this->assertSame('BANK-123456', $payment->transaction_id);
        $this->assertSame(20000, $sale->fresh()->remaining_amount);

        $receipt = $this->get(route('payments.receipt', $payment));
        $receipt->assertOk();
        $receipt->assertSee('Payment Method');
        $receipt->assertSee('Bank Transfer');
        $receipt->assertSee('Transaction ID / Reference Number');
        $receipt->assertSee('BANK-123456');

        $history = $this->get(route('sales.payments', $sale));
        $history->assertOk();
        $history->assertSee('Bank Transfer');
        $history->assertSee('BANK-123456');
    }

    public function test_other_method_keeps_transaction_id_optional(): void
    {
        $sale = $this->makeSale();

        $response = $this->post(route('payments.store'), $this->payload($sale, [
            'payment_method' => Payment::METHOD_OTHER,
            'transaction_id' => '',
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertNull(Payment::query()
            ->where('payment_type', Payment::TYPE_INSTALLMENT)
            ->firstOrFail()
            ->transaction_id);
    }

    public function test_all_supported_payment_methods_pass_validation(): void
    {
        foreach (array_keys(Payment::methodLabels()) as $method) {
            $sale = $this->makeSale();
            $transactionId = $method === Payment::METHOD_CASH || $method === Payment::METHOD_OTHER
                ? null
                : 'REF-'.$method;

            $response = $this->post(route('payments.store'), $this->payload($sale, [
                'payment_method' => $method,
                'transaction_id' => $transactionId,
            ]));

            $response->assertSessionHasNoErrors();
            $this->assertSame($method, Payment::query()
                ->where('payment_type', Payment::TYPE_INSTALLMENT)
                ->latest('id')
                ->firstOrFail()
                ->payment_method);
        }
    }

    private function makeSale(): Sale
    {
        Setting::query()->updateOrCreate(['key' => 'receipt_prefix'], ['value' => 'R-']);
        Setting::query()->updateOrCreate(['key' => 'default_penalty_percent'], ['value' => '20']);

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
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Sale $sale, array $overrides): array
    {
        return array_merge([
            'sale_id' => $sale->id,
            'payment_date' => '2026-06-10',
            'amount_paid' => 10000,
            'payment_type' => Payment::TYPE_INSTALLMENT,
            'payment_method' => Payment::METHOD_CASH,
            'transaction_id' => null,
            'notes' => null,
        ], $overrides);
    }
}

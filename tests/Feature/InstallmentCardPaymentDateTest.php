<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\PaymentService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallmentCardPaymentDateTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_shows_actual_payment_dates_for_partial_and_cross_installment_payments(): void
    {
        $sale = $this->makeSale();
        $payments = app(PaymentService::class);

        $payments->take($this->paymentPayload($sale, '2026-06-10', 15000));
        $payments->take($this->paymentPayload($sale, '2026-06-11', 4000));

        $sale->load(['installmentSchedules', 'payments']);
        $dates = $sale->paymentDatesByInstallment();
        $allocations = $sale->paymentAllocationsByInstallment();
        $rows = $sale->installmentSchedules->keyBy('installment_number');

        $this->assertSame(['2026-06-10'], $dates[$rows[1]->id]);
        $this->assertSame(['2026-06-10', '2026-06-11'], $dates[$rows[2]->id]);
        $this->assertArrayNotHasKey($rows[3]->id, $dates);
        $this->assertSame([
            ['date' => '2026-06-10', 'receipt_number' => 'R-000002', 'amount' => 10000],
        ], $allocations[$rows[1]->id]);
        $this->assertSame([
            ['date' => '2026-06-10', 'receipt_number' => 'R-000002', 'amount' => 5000],
            ['date' => '2026-06-11', 'receipt_number' => 'R-000003', 'amount' => 4000],
        ], $allocations[$rows[2]->id]);
        $this->assertSame([
            'amount' => 40000,
            'payment_amount' => 29000,
        ], $sale->installmentCardTotals());

        $response = $this->get(route('sales.card', $sale));

        $response->assertOk();
        $response->assertSee('Date of Pay');
        $response->assertSee('Receipt Number');
        $response->assertSee('Payment Amount');
        $response->assertSee('R-000002');
        $response->assertSee('R-000003');
        $response->assertSee('10-06-2026');
        $response->assertSee('11-06-2026');
        $response->assertSee('Rs. 10,000');
        $response->assertSee('Rs. 5,000');
        $response->assertSee('Rs. 4,000');
        $response->assertSee('Rs. 40,000');
        $response->assertSee('Rs. 29,000');
        $response->assertSee('class="installment-totals"', false);
        $response->assertSee('01-07-2026');
        $response->assertSee('—');
    }

    public function test_card_lists_the_received_advance_before_the_first_installment(): void
    {
        $sale = $this->makeSale();
        $advance = $sale->payments()->where('payment_type', Payment::TYPE_ADVANCE)->sole();
        $advance->update(['payment_date' => '2026-06-03']);

        $this->get(route('sales.card', $sale))
            ->assertOk()
            ->assertSeeInOrder([
                '<td>Advance</td>',
                '01-06-2026',
                'Rs. 10,000',
                '03-06-2026',
                $advance->receipt_number,
                'Rs. 10,000',
                '<td>Paid</td>',
                '<td>1</td>',
                '01-07-2026',
            ], false);
    }

    public function test_card_has_no_advance_row_when_the_sale_had_no_advance(): void
    {
        $sale = $this->makeSale(['advance_amount' => 0, 'number_of_installments' => 4]);

        $this->get(route('sales.card', $sale))
            ->assertOk()
            ->assertDontSee('<td>Advance</td>', false);
        $this->assertSame(['amount' => 40000, 'payment_amount' => 0], $sale->installmentCardTotals());
    }

    public function test_reversed_advance_is_not_shown_or_counted_as_received(): void
    {
        $sale = $this->makeSale();
        $advance = $sale->payments()->where('payment_type', Payment::TYPE_ADVANCE)->sole();
        app(PaymentService::class)->reverse($advance, 'غلط رقم');

        $this->get(route('sales.card', $sale))
            ->assertOk()
            ->assertDontSee('<td>Advance</td>', false);
        $this->assertSame(['amount' => 30000, 'payment_amount' => 0], $sale->fresh()->installmentCardTotals());
    }

    public function test_card_pdf_uses_the_payment_date_column(): void
    {
        $sale = $this->makeSale();

        $response = $this->get(route('sales.card.pdf', $sale));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_reversed_payment_does_not_add_a_payment_date(): void
    {
        $sale = $this->makeSale();
        $payments = app(PaymentService::class);
        $payment = $payments->take($this->paymentPayload($sale, '2026-06-10', 10000));

        $payments->reverse($payment, 'غلط رقم');

        $sale->load(['installmentSchedules', 'payments']);
        $dates = $sale->paymentDatesByInstallment();

        $this->assertSame([], $dates);
    }

    public function test_card_keeps_historical_sale_customer_visible_after_customer_soft_delete(): void
    {
        $sale = $this->makeSale();
        $sale->customer->delete();

        $response = $this->get(route('sales.card', $sale));

        $response->assertOk();
        $response->assertSee($sale->customer->name);
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentPayload(Sale $sale, string $date, int $amount): array
    {
        return [
            'sale_id' => $sale->id,
            'payment_date' => $date,
            'amount_paid' => $amount,
            'payment_type' => Payment::TYPE_INSTALLMENT,
            'notes' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeSale(array $overrides = []): Sale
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
            'advance_amount' => 10000,
            'number_of_installments' => 3,
            'installment_amount' => 10000,
            'first_due_date' => '2026-07-01',
            'late_penalty_percent' => 20,
            'notes' => null,
            ...$overrides,
        ]);
    }
}

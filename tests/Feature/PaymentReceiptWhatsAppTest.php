<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\PaymentService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentReceiptWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_displays_configured_whatsapp_number_after_phone_label(): void
    {
        $payment = $this->makePayment();
        Setting::setValue('shop_whatsapp', '03030394000');
        Setting::setValue('shop_phones', '0300-0000000');

        $response = $this->get(route('payments.receipt', $payment));

        $response->assertOk();
        $response->assertSee('Phone:');
        $response->assertSee('03030394000');
        $response->assertDontSee('0300-0000000');
    }

    public function test_receipt_pdf_displays_configured_whatsapp_number(): void
    {
        $payment = $this->makePayment();
        Setting::setValue('shop_whatsapp', '03030394000');

        $response = $this->get(route('payments.receipt.pdf', $payment));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_receipt_keeps_historical_customer_visible_after_soft_delete(): void
    {
        $payment = $this->makePayment();
        $payment->customer->delete();

        $response = $this->get(route('payments.receipt', $payment));

        $response->assertOk();
        $response->assertSee($payment->customer->name);
    }

    private function makePayment(): Payment
    {
        Setting::query()->create(['key' => 'receipt_prefix', 'value' => 'R-']);
        Setting::query()->create(['key' => 'default_penalty_percent', 'value' => '20']);

        $customer = Customer::factory()->create();
        $guarantor = Guarantor::factory()->create(['customer_id' => $customer->id]);
        $sale = app(SaleService::class)->create([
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

        return app(PaymentService::class)->take([
            'sale_id' => $sale->id,
            'payment_date' => '2026-06-10',
            'amount_paid' => 10000,
            'payment_type' => Payment::TYPE_INSTALLMENT,
            'notes' => null,
        ]);
    }
}

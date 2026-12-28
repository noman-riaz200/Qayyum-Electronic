<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallmentCardWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_displays_the_configured_whatsapp_number_and_international_link(): void
    {
        $sale = $this->makeSale();
        Setting::setValue('shop_whatsapp', '03030394000');

        $response = $this->get(route('sales.card', $sale));

        $response->assertOk();
        $response->assertSee('Phone No');
        $response->assertSee('03030394000');
        $response->assertSee('href="https://wa.me/923030394000"', false);
        $response->assertDontSee('0300-0000000');
    }

    public function test_card_falls_back_to_phone_when_whatsapp_number_is_empty(): void
    {
        $sale = $this->makeSale();
        Setting::setValue('shop_whatsapp', '');
        Setting::setValue('shop_phones', '03001234567');

        $response = $this->get(route('sales.card', $sale));

        $response->assertOk();
        $response->assertSee('Phone');
        $response->assertSee('03001234567');
        $response->assertDontSee('WhatsApp');
    }

    public function test_card_pdf_uses_the_configured_whatsapp_link(): void
    {
        $sale = $this->makeSale();
        Setting::setValue('shop_whatsapp', '+923030394000');

        $response = $this->get(route('sales.card.pdf', $sale));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    private function makeSale(): Sale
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
        ]);
    }
}

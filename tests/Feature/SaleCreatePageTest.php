<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleCreatePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_dropdown_shows_formatted_cnic(): void
    {
        $customer = Customer::factory()->create([
            'name' => 'Muhammad Ali',
            'phone' => '03001234567',
            'cnic' => '3520212345671',
        ]);

        $this->get(route('sales.create'))
            ->assertOk()
            ->assertSee('Khata No: '.$customer->khata_number.' | Name: Muhammad Ali | Phone: 03001234567 | CNIC: 35202-1234567-1');
    }

    public function test_guarantor_options_include_formatted_cnic_or_a_dash_when_missing(): void
    {
        $customer = Customer::factory()->create();
        Guarantor::factory()->for($customer)->create(['cnic' => '3520212345671']);
        Guarantor::factory()->for($customer)->create(['cnic' => null]);

        $response = $this->get(route('sales.create'))->assertOk();

        $this->assertEqualsCanonicalizing(
            ['35202-1234567-1', '—'],
            $response->viewData('customerOptions')[0]['guarantors']->pluck('cnic')->all()
        );
    }
}

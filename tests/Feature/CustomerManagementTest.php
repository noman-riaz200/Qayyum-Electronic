<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_shopkeeper_can_create_a_customer_with_guarantor(): void
    {
        $response = $this->post(route('customers.store'), $this->validPayload());

        $customer = Customer::query()->where('cnic', '3630211111111')->first();

        $this->assertNotNull($customer);
        $response->assertRedirect(route('customers.show', $customer));
        $this->assertSame('473', $customer->khata_number);
        $this->assertSame('03009990001', $customer->phone);
        $this->assertDatabaseHas('guarantors', [
            'customer_id' => $customer->id,
            'name' => 'طارق محمود',
            'phone' => '03119990001',
        ]);
        $this->assertTrue($customer->guarantors()->where('name', 'طارق محمود')->exists());
    }

    public function test_duplicate_cnic_does_not_create_another_customer(): void
    {
        $existing = Customer::factory()->create([
            'cnic' => '3630211111111',
            'phone' => '03001110001',
        ]);

        $response = $this->from(route('customers.create'))
            ->post(route('customers.store'), $this->validPayload([
                'cnic' => '36302-1111111-1',
                'phone' => '03009990002',
            ]));

        $response->assertRedirect(route('customers.create'));
        $response->assertSessionHas('duplicate_customer_id', $existing->id);
        $this->assertSame(1, Customer::query()->count());
    }

    public function test_duplicate_phone_does_not_create_another_customer(): void
    {
        $existing = Customer::factory()->create([
            'cnic' => '3630299999999',
            'phone' => '03009990001',
        ]);

        $response = $this->from(route('customers.create'))
            ->post(route('customers.store'), $this->validPayload([
                'cnic' => '3630211111111',
                'phone' => '0300-9990001',
            ]));

        $response->assertRedirect(route('customers.create'));
        $response->assertSessionHas('duplicate_customer_id', $existing->id);
        $this->assertSame(1, Customer::query()->count());
    }

    public function test_customer_with_unpaid_balance_cannot_be_deleted(): void
    {
        $customer = Customer::factory()->create();
        Sale::factory()->create([
            'customer_id' => $customer->id,
            'guarantor_id' => Guarantor::factory()->create(['customer_id' => $customer->id])->id,
            'remaining_amount' => 15000,
            'status' => Sale::STATUS_ACTIVE,
        ]);

        $response = $this->from(route('customers.show', $customer))
            ->delete(route('customers.destroy', $customer));

        $response->assertRedirect(route('customers.show', $customer));
        $this->assertNull($customer->fresh()->deleted_at);
    }

    public function test_customer_with_zero_balance_can_be_soft_deleted(): void
    {
        $customer = Customer::factory()->create();

        $response = $this->delete(route('customers.destroy', $customer));

        $response->assertRedirect(route('customers.index'));
        $this->assertSoftDeleted($customer);
    }

    public function test_cnic_with_dashes_is_stored_without_dashes(): void
    {
        $this->post(route('customers.store'), $this->validPayload([
            'cnic' => '36302-1111111-1',
        ]));

        $this->assertDatabaseHas('customers', [
            'cnic' => '3630211111111',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'khata_number' => '473',
            'name' => 'محمد اسلم',
            'father_name' => 'غلام رسول',
            'cnic' => '3630211111111',
            'phone' => '03009990001',
            'address' => 'ملتان',
            'occupation' => 'دکاندار',
            'shop_or_work_address' => 'حسین آگاہی',
            'notes' => null,
            'guarantor_name' => 'طارق محمود',
            'guarantor_father_name' => 'محمود احمد',
            'guarantor_cnic' => '3630299990001',
            'guarantor_phone' => '03119990001',
            'guarantor_address' => 'ملتان',
            'guarantor_occupation' => 'کاروبار',
            'guarantor_work_address' => 'ملتان',
        ], $overrides);
    }
}

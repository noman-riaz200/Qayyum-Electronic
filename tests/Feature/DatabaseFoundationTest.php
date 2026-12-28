<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Setting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_seeder_creates_ten_customers_with_related_records(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(10, Customer::query()->count());
        $this->assertGreaterThanOrEqual(10, Guarantor::query()->count());
        $this->assertSame(10, Sale::query()->count());
        $this->assertGreaterThan(10, Payment::query()->count());
        $this->assertSame('Al Qayyum Electronics', Setting::getValue('shop_name'));
        $this->assertSame('R-', Setting::getValue('receipt_prefix'));
    }

    public function test_customer_outstanding_balance_and_sale_paid_amount(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = Customer::query()->where('khata_number', '463')->firstOrFail();
        $sale = $customer->sales()->firstOrFail();

        $this->assertSame($sale->total_amount - $sale->remaining_amount, $sale->paidAmount());
        $this->assertSame($sale->remaining_amount, $customer->totalOutstandingBalance());
        $this->assertTrue($customer->hasOutstandingBalance());
    }

    public function test_one_guarantor_can_be_linked_to_many_customers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $shared = Guarantor::query()->where('cnic', '3630298765431')->firstOrFail();

        $this->assertGreaterThanOrEqual(2, $shared->customers()->count());
    }

    public function test_completed_sale_has_zero_remaining_balance(): void
    {
        $this->seed(DatabaseSeeder::class);

        $sale = Sale::query()->where('item_name', 'اوون مائیکروویو')->firstOrFail();

        $this->assertTrue($sale->isCompleted());
        $this->assertSame(0, $sale->remaining_amount);
        $this->assertSame($sale->total_amount, $sale->paidAmount());
    }
}

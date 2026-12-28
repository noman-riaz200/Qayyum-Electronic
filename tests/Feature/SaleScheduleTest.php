<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\InstallmentSchedule;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\InstallmentScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_uses_last_day_when_month_has_no_31st(): void
    {
        $sale = $this->createSale([
            'sale_date' => '2026-01-15',
            'first_due_date' => '2026-01-31',
            'total_amount' => 40000,
            'advance_amount' => 10000,
            'number_of_installments' => 3,
            'installment_amount' => 10000,
        ]);

        $dates = $sale->installmentSchedules()->orderBy('installment_number')->pluck('due_date')
            ->map(fn ($date) => $date->toDateString())
            ->all();

        $this->assertSame(['2026-01-31', '2026-02-28', '2026-03-31'], $dates);
    }

    public function test_last_installment_takes_leftover_so_total_is_exact(): void
    {
        $sale = $this->createSale([
            'sale_date' => '2026-04-01',
            'first_due_date' => '2026-05-01',
            'total_amount' => 15000,
            'advance_amount' => 5000,
            'number_of_installments' => 3,
            'installment_amount' => 3334,
        ]);

        $amounts = $sale->installmentSchedules()->orderBy('installment_number')->pluck('amount_due')->all();

        $this->assertSame([3334, 3334, 3332], $amounts);
        $this->assertSame(10000, array_sum($amounts));
        $this->assertSame(10000, $sale->remaining_amount);
    }

    public function test_saving_sale_creates_advance_receipt_and_schedule(): void
    {
        Setting::query()->create(['key' => 'receipt_prefix', 'value' => 'R-']);
        Setting::query()->create(['key' => 'default_penalty_percent', 'value' => '20']);

        $customer = Customer::factory()->create();
        $guarantor = Guarantor::factory()->create(['customer_id' => $customer->id]);

        $response = $this->post(route('sales.store'), [
            'customer_id' => $customer->id,
            'guarantor_id' => $guarantor->id,
            'sale_date' => '2026-06-01',
            'item_name' => 'ایل ای ڈی ٹی وی',
            'engine_chassis_number' => null,
            'total_amount' => 50000,
            'advance_amount' => 10000,
            'number_of_installments' => 4,
            'installment_amount' => 10000,
            'first_due_date' => '2026-07-01',
            'late_penalty_percent' => 20,
        ]);

        $sale = Sale::query()->first();
        $response->assertRedirect(route('sales.show', $sale));
        $this->assertSame(40000, $sale->remaining_amount);
        $this->assertSame(4, InstallmentSchedule::query()->where('sale_id', $sale->id)->count());
        $this->assertDatabaseHas('payments', [
            'sale_id' => $sale->id,
            'payment_type' => Payment::TYPE_ADVANCE,
            'amount_paid' => 10000,
            'receipt_number' => 'R-000001',
        ]);
    }

    public function test_advance_cannot_be_greater_than_total(): void
    {
        $customer = Customer::factory()->create();
        $guarantor = Guarantor::factory()->create(['customer_id' => $customer->id]);

        $response = $this->from(route('sales.create'))->post(route('sales.store'), [
            'customer_id' => $customer->id,
            'guarantor_id' => $guarantor->id,
            'sale_date' => '2026-06-01',
            'item_name' => 'فریج',
            'total_amount' => 10000,
            'advance_amount' => 12000,
            'number_of_installments' => 2,
            'installment_amount' => 1000,
            'first_due_date' => '2026-07-01',
            'late_penalty_percent' => 20,
        ]);

        $response->assertRedirect(route('sales.create'));
        $response->assertSessionHasErrors('advance_amount');
        $this->assertSame(0, Sale::query()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createSale(array $overrides): Sale
    {
        Setting::query()->create(['key' => 'receipt_prefix', 'value' => 'R-']);

        $customer = Customer::factory()->create();
        $guarantor = Guarantor::factory()->create(['customer_id' => $customer->id]);

        $this->post(route('sales.store'), array_merge([
            'customer_id' => $customer->id,
            'guarantor_id' => $guarantor->id,
            'item_name' => 'موٹر سائیکل',
            'late_penalty_percent' => 20,
        ], $overrides))->assertSessionHasNoErrors();

        return Sale::query()->latest('id')->firstOrFail();
    }

    public function test_service_end_of_month_helper(): void
    {
        $service = new InstallmentScheduleService;
        $first = now()->setDate(2026, 1, 31);

        $this->assertSame('2026-02-28', $service->dueDate($first, 2, 31)->toDateString());
        $this->assertSame('2026-03-31', $service->dueDate($first, 3, 31)->toDateString());
    }
}

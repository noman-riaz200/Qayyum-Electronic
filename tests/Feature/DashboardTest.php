<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\InstallmentSchedule;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_today_list_shows_the_installment_due_today(): void
    {
        $this->travelTo('2026-12-25 09:00:00');
        $sale = $this->makeSaleWithInstallment('2026-12-25', 12000, 0, InstallmentSchedule::STATUS_PENDING);

        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee($sale->customer->name);
        $response->assertSee($sale->item_name);
        $response->assertSee('12,000');
        $response->assertSee('sale_id='.$sale->id, false);
        $response->assertSee('Collect Payment');
    }

    public function test_partly_paid_installment_counts_as_overdue_for_the_unpaid_part(): void
    {
        $this->travelTo('2026-12-25 09:00:00');
        $sale = $this->makeSaleWithInstallment('2026-11-20', 10000, 4000, InstallmentSchedule::STATUS_PARTIAL);

        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee($sale->customer->name);
        $response->assertSee('6,000');
        $response->assertSee('35');
        $this->assertDatabaseMissing('installment_schedules', [
            'sale_id' => $sale->id,
            'status' => 'overdue',
        ]);
    }

    public function test_daily_popup_appears_once_and_stays_closed_for_the_day(): void
    {
        $this->travelTo('2026-12-25 09:00:00');
        $this->makeSaleWithInstallment('2026-12-25', 8000, 0, InstallmentSchedule::STATUS_PENDING);
        $this->makeSaleWithInstallment('2026-12-01', 5000, 0, InstallmentSchedule::STATUS_PENDING);

        $firstVisit = $this->get(route('dashboard'));
        $firstVisit->assertOk();
        $firstVisit->assertSee('1 installments are due today and 1 customers are overdue.');
        $firstVisit->assertSee('dailyDueAlert', false);

        $dismiss = $this->from(route('dashboard'))->post(route('dashboard.alert.dismiss'));
        $dismiss->assertRedirect(route('dashboard'));
        $dismiss->assertCookie('daily_due_alert', '2026-12-25');

        $secondVisit = $this->withCookie('daily_due_alert', '2026-12-25')->get(route('dashboard'));
        $secondVisit->assertOk();
        $secondVisit->assertDontSee('dailyDueAlert', false);
    }

    private function makeSaleWithInstallment(string $dueDate, int $amountDue, int $amountPaid, string $status): Sale
    {
        $customer = Customer::factory()->create();
        $guarantor = Guarantor::factory()->create(['customer_id' => $customer->id]);
        $sale = Sale::factory()->create([
            'customer_id' => $customer->id,
            'guarantor_id' => $guarantor->id,
            'item_name' => 'ٹیسٹ فریج',
            'status' => Sale::STATUS_ACTIVE,
            'remaining_amount' => $amountDue - $amountPaid,
        ]);

        InstallmentSchedule::factory()->create([
            'sale_id' => $sale->id,
            'installment_number' => 1,
            'due_date' => $dueDate,
            'amount_due' => $amountDue,
            'amount_paid' => $amountPaid,
            'status' => $status,
        ]);

        return $sale->fresh(['customer']);
    }
}

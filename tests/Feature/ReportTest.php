<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-25 09:00:00');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_reports_index_shows_period_picker_and_report_links(): void
    {
        $response = $this->get(route('reports.index'));

        $response->assertOk();
        $response->assertSee('Reports');
        $response->assertSee('Today');
        $response->assertSee('Last 10 years');
        $response->assertSee('Shop ledger summary');
        $response->assertSee('One customer ledger');
        $response->assertSeeText('01-12-2026 to 31-12-2026');
    }

    public function test_shop_ledger_summary_matches_seeded_totals(): void
    {
        $response = $this->get(route('reports.show', $this->fullPeriod('summary')));

        $response->assertOk();
        $response->assertSee('Shop ledger summary');
        $response->assertSeeText('01-01-2025 to 31-12-2026');
        $response->assertSee('Customers who bought');
        $response->assertSee('Rs. 1,014,000');
        $response->assertSee('Rs. 204,000');
        $response->assertSee('Rs. 294,836');
        $response->assertSee('Rs. 498,836');
        $response->assertSee('Rs. 515,164');
        $response->assertSee('10');
    }

    public function test_customers_on_installments_are_sorted_by_remaining_and_totalled(): void
    {
        $response = $this->get(route('reports.show', $this->fullPeriod('installments')));

        $response->assertOk();
        $response->assertSeeInOrder(['Muhammad Aslam', 'Sara Khan', 'Imran Yousaf']);
        $response->assertSee('Rs. 120,000');
        $response->assertSee('Rs. 515,164');
        $response->assertDontSee('Bilal Ahmad');
    }

    public function test_outstanding_report_lists_customers_who_still_owe_money(): void
    {
        $response = $this->get(route('reports.show', $this->fullPeriod('outstanding')));

        $response->assertOk();
        $response->assertSee('Muhammad Aslam');
        $response->assertSee('Waqas Mahmood');
        $response->assertSee('Rs. 515,164');
        $response->assertDontSee('Bilal Ahmad');

        $filtered = $this->get(route('reports.show', array_merge($this->fullPeriod('outstanding'), ['days' => 30])));
        $filtered->assertOk();
        $filtered->assertSee('Rs. 515,164');
    }

    public function test_overdue_report_shows_late_days_and_overdue_amount(): void
    {
        $response = $this->get(route('reports.show', $this->fullPeriod('overdue')));

        $response->assertOk();
        $response->assertSee('Muhammad Aslam');
        $response->assertSee('Rs. 450,164');
        $response->assertSee('44');
    }

    public function test_collection_report_counts_payments_and_ignores_reversed_rows(): void
    {
        $response = $this->get(route('reports.show', $this->fullPeriod('collection')));

        $response->assertOk();
        $response->assertSee('Rs. 498,836');
        $response->assertSee('Daily collection');

        $payment = Payment::query()->where('payment_type', Payment::TYPE_INSTALLMENT)->firstOrFail();
        $payment->update(['reversed_at' => now()]);

        $reversed = $this->get(route('reports.show', $this->fullPeriod('collection')));
        $reversed->assertOk();
        $reversed->assertSee($payment->receipt_number);
        $reversed->assertSee('Reversed');
        $reversed->assertSee('Rs. '.number_format(498836 - $payment->amount_paid));
    }

    public function test_sales_report_lists_every_seeded_sale(): void
    {
        $response = $this->get(route('reports.show', $this->fullPeriod('sales')));

        $response->assertOk();
        $response->assertSee('ہونڈا CD 70 موٹر سائیکل');
        $response->assertSee('Yamaha YBR 125');
        $response->assertSee('Rs. 1,014,000');
        $response->assertSee('Rs. 204,000');
        $response->assertSee('Rs. 515,164');
    }

    public function test_upcoming_dues_are_grouped_for_the_selected_range(): void
    {
        $response = $this->get(route('reports.show', [
            'report' => 'upcoming',
            'preset' => 'custom',
            'from' => '2026-12-01',
            'to' => '2026-12-31',
        ]));

        $response->assertOk();
        $response->assertSee('01-12-2026');
        $response->assertSee('03-12-2026');
        $response->assertSee('10-12-2026');
        $response->assertSee('Rs. 35,000');
    }

    public function test_single_customer_ledger_shows_khata_rows_and_guarantor(): void
    {
        $customer = Customer::query()->where('khata_number', '463')->firstOrFail();

        $response = $this->get(route('reports.show', array_merge($this->fullPeriod('customer'), [
            'customer_id' => $customer->id,
        ])));

        $response->assertOk();
        $response->assertSee('Muhammad Aslam');
        $response->assertSee('طارق محمود');
        $response->assertSee('ہونڈا CD 70 موٹر سائیکل');
        $response->assertSee('Rs. 35,000');
        $response->assertSee('Rs. 120,000');
        $response->assertSee('R-');
    }

    public function test_print_view_shows_shop_name_period_and_report_title(): void
    {
        $response = $this->get(route('reports.print', $this->fullPeriod('sales')));

        $response->assertOk();
        $response->assertSee('Al Qayyum Electronics');
        $response->assertSee('Sales report');
        $response->assertSeeText('01-01-2025 to 31-12-2026');
        $response->assertSee('Print date');
    }

    public function test_excel_and_pdf_downloads_return_files_with_the_right_headers(): void
    {
        $excel = $this->get(route('reports.excel', [
            'report' => 'collection',
            'preset' => 'this_month',
        ]));

        $excel->assertOk();
        $excel->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString(
            'collection_2026-12-01_to_2026-12-31.xlsx',
            (string) $excel->headers->get('content-disposition')
        );

        $pdf = $this->get(route('reports.pdf', [
            'report' => 'sales',
            'preset' => 'this_month',
        ]));

        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            'sales_2026-12-01_to_2026-12-31.pdf',
            (string) $pdf->headers->get('content-disposition')
        );
    }

    public function test_large_period_download_is_prepared_without_timing_out_the_first_page(): void
    {
        $response = $this->get(route('reports.excel', [
            'report' => 'collection',
            'preset' => 'last_10_years',
        ]));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('/reports/export/', $location);

        $token = basename(parse_url($location, PHP_URL_PATH) ?: '');
        $this->get(route('reports.export.build', $token))->assertRedirect();

        $download = $this->get(route('reports.export', $token));
        $download->assertOk();
        $this->assertStringContainsString(
            'collection_2016-12-25_to_2026-12-25.xlsx',
            (string) $download->headers->get('content-disposition')
        );
    }

    /**
     * @return array<string, string>
     */
    private function fullPeriod(string $report): array
    {
        return [
            'report' => $report,
            'preset' => 'custom',
            'from' => '2025-01-01',
            'to' => '2026-12-31',
        ];
    }
}

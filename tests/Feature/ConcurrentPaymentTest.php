<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\Setting;
use App\Services\SaleService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConcurrentPaymentTest extends TestCase
{
    public function test_two_payments_saved_at_the_same_moment_get_different_receipts(): void
    {
        $database = 'al_qayyum_test';
        $mysql = 'D:\\Software\\mariadb-11.4.14-winx64\\bin\\mysql.exe';

        if (! file_exists($mysql)) {
            $this->markTestSkipped('MariaDB client is not available for the concurrent payment test.');
        }

        exec('"'.$mysql.'" -u root --port=3306 -e "CREATE DATABASE IF NOT EXISTS '.$database.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"');

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => $database,
        ]);
        DB::purge('mysql');
        DB::reconnect('mysql');
        Artisan::call('migrate:fresh');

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

        $saleId = $sale->id;
        DB::disconnect('mysql');

        $out1 = storage_path('framework/receipt-1.txt');
        $out2 = storage_path('framework/receipt-2.txt');
        @unlink($out1);
        @unlink($out2);

        $php = PHP_BINARY;
        $worker = base_path('tests/bin/take_payment_worker.php');

        try {
            $proc1 = proc_open([$php, $worker, 'mysql', $database, (string) $saleId, '5000', $out1], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes1);
            $proc2 = proc_open([$php, $worker, 'mysql', $database, (string) $saleId, '5000', $out2], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes2);

            $this->assertNotFalse($proc1);
            $this->assertNotFalse($proc2);

            proc_close($proc1);
            proc_close($proc2);

            $receipt1 = trim((string) file_get_contents($out1));
            $receipt2 = trim((string) file_get_contents($out2));

            $this->assertStringStartsNotWith('ERROR', $receipt1, $receipt1);
            $this->assertStringStartsNotWith('ERROR', $receipt2, $receipt2);
            $this->assertNotSame($receipt1, $receipt2);
        } finally {
            DB::purge('mysql');
            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => ':memory:',
            ]);
            DB::reconnect('sqlite');
        }
    }
}

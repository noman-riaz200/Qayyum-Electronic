<?php

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Contracts\Console\Kernel;

[$script, $connection, $database, $saleId, $amount, $output] = $argv;

putenv('APP_ENV=testing');
putenv('DB_CONNECTION='.$connection);
putenv('DB_DATABASE='.$database);
$_ENV['APP_ENV'] = 'testing';
$_ENV['DB_CONNECTION'] = $connection;
$_ENV['DB_DATABASE'] = $database;
$_SERVER['APP_ENV'] = 'testing';
$_SERVER['DB_CONNECTION'] = $connection;
$_SERVER['DB_DATABASE'] = $database;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

usleep(250000);

try {
    $payment = app(PaymentService::class)->take([
        'sale_id' => (int) $saleId,
        'payment_date' => now()->toDateString(),
        'amount_paid' => (int) $amount,
        'payment_type' => Payment::TYPE_INSTALLMENT,
        'payment_method' => Payment::METHOD_CASH,
        'transaction_id' => null,
        'notes' => 'concurrent',
    ]);
    file_put_contents($output, $payment->receipt_number);
    exit(0);
} catch (Throwable $e) {
    file_put_contents($output, 'ERROR: '.$e->getMessage());
    exit(1);
}

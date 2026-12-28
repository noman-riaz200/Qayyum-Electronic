<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuarantorController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallmentScheduleController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::get('/', HomeController::class)->name('home');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('dashboard/alert/dismiss', [DashboardController::class, 'dismissAlert'])->name('dashboard.alert.dismiss');

    Route::get('search', [SearchController::class, 'index'])->name('search.index');
    Route::get('search/suggest', [SearchController::class, 'suggest'])->name('search.suggest');

    Route::resource('customers', CustomerController::class);

    Route::get('customers/{customer}/guarantors/create', [GuarantorController::class, 'create'])
        ->name('customers.guarantors.create');
    Route::post('customers/{customer}/guarantors', [GuarantorController::class, 'store'])
        ->name('customers.guarantors.store');
    Route::get('guarantors/{guarantor}/edit', [GuarantorController::class, 'edit'])
        ->name('guarantors.edit');
    Route::put('guarantors/{guarantor}', [GuarantorController::class, 'update'])
        ->name('guarantors.update');

    Route::get('sales/create', [SaleController::class, 'create'])->name('sales.create');
    Route::post('sales', [SaleController::class, 'store'])->name('sales.store');
    Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::get('sales/{sale}/edit', [SaleController::class, 'edit'])->name('sales.edit');
    Route::put('sales/{sale}', [SaleController::class, 'update'])->name('sales.update');
    Route::get('sales/{sale}/agreement', [SaleController::class, 'agreement'])->name('sales.agreement');
    Route::get('sales/{sale}/agreement.pdf', [SaleController::class, 'agreementPdf'])->name('sales.agreement.pdf');
    Route::get('sales/{sale}/card', [SaleController::class, 'card'])->name('sales.card');
    Route::get('sales/{sale}/card.pdf', [SaleController::class, 'cardPdf'])->name('sales.card.pdf');
    Route::get('sales/{sale}/payments', [PaymentController::class, 'saleHistory'])->name('sales.payments');
    Route::post('sales/{sale}/default', [SaleController::class, 'markDefaulted'])->name('sales.default');
    Route::post('sales/{sale}/returns', [PurchaseReturnController::class, 'store'])
        ->name('sales.returns.store');
    Route::put('purchase-returns/{purchaseReturn}/refund-status', [PurchaseReturnController::class, 'updateRefundStatus'])
        ->name('purchase-returns.refund-status.update');
    Route::put('sales/{sale}/installment-schedule', [InstallmentScheduleController::class, 'update'])
        ->name('sales.installment-schedule.update');

    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
    Route::get('payments/{payment}/receipt.pdf', [PaymentController::class, 'receiptPdf'])->name('payments.receipt.pdf');
    Route::post('payments/{payment}/reverse', [PaymentController::class, 'reverse'])->name('payments.reverse');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export/{token}', [ReportController::class, 'exportStatus'])->name('reports.export');
    Route::get('reports/export/{token}/build', [ReportController::class, 'exportBuild'])->name('reports.export.build');
    Route::get('reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('reports/{report}/print', [ReportController::class, 'print'])->name('reports.print');
    Route::get('reports/{report}/excel', [ReportController::class, 'excel'])->name('reports.excel');
    Route::get('reports/{report}/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

    Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
    Route::get('backups/download/{file?}', [BackupController::class, 'download'])
        ->where('file', '[A-Za-z0-9_.-]+')
        ->name('backups.download');
    Route::get('backups/restore', [BackupController::class, 'restoreForm'])->name('backups.restore');
    Route::post('backups/restore', [BackupController::class, 'restore'])->name('backups.restore.store');

    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    Route::get('settings/terms', [SettingController::class, 'editTerms'])->name('settings.terms.edit');
    Route::get('settings/whatsapp', [SettingController::class, 'editWhatsApp'])->name('settings.whatsapp.edit');

    Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');
});

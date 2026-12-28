<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseReturnRequest;
use App\Http\Requests\UpdateRefundStatusRequest;
use App\Models\ActivityLog;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Services\ActivityLogger;
use App\Services\PurchaseReturnService;
use Illuminate\Http\RedirectResponse;

class PurchaseReturnController extends Controller
{
    public function store(
        StorePurchaseReturnRequest $request,
        Sale $sale,
        PurchaseReturnService $returns,
        ActivityLogger $activity,
    ): RedirectResponse {
        $purchaseReturn = $returns->create($sale, $request->validated());
        $sale->load('customer');
        $activity->record(
            ActivityLog::PURCHASE_RETURNED,
            'Purchase returned: '.$sale->item_name.' — khata '.$sale->customer?->khata_number,
            $purchaseReturn
        );

        return redirect()
            ->route('customers.show', $sale->customer)
            ->with('success', 'The purchase return was saved and the outstanding balance was cleared.');
    }

    public function updateRefundStatus(
        UpdateRefundStatusRequest $request,
        PurchaseReturn $purchaseReturn,
        PurchaseReturnService $returns,
        ActivityLogger $activity,
    ): RedirectResponse {
        $purchaseReturn = $returns->updateRefundStatus($purchaseReturn, $request->validated('refund_status'));

        if ($purchaseReturn->isRefundPending()) {
            return back()->with('success', 'The refund status was saved as Refund Pending.');
        }

        $purchaseReturn->load(['sale', 'customer']);
        $activity->record(
            ActivityLog::REFUND_PAID,
            'Refund paid: '.$purchaseReturn->sale?->item_name.' — khata '.$purchaseReturn->customer?->khata_number,
            $purchaseReturn
        );

        return back()->with('success', 'The refund was marked as Refund Paid.');
    }
}

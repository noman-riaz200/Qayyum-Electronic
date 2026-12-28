<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseReturnRequest;
use App\Models\ActivityLog;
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
}

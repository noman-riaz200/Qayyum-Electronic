@props(['purchaseReturn' => null, 'item' => null])

@if ($purchaseReturn?->isRefundPending())
    <div class="mt-2">
        <button
            type="button"
            class="btn btn-sm btn-outline-secondary text-nowrap"
            data-refund-update
            data-action="{{ route('purchase-returns.refund-status.update', $purchaseReturn) }}"
            data-item="{{ $item }}"
            data-refund="{{ \App\Support\Format::money($purchaseReturn->refund_amount) }}"
        >Refund Update</button>
    </div>
@endif

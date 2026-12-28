{{-- One dialog for every Refund Update button on the page; app.js opens it. --}}
<div class="modal fade" id="refundUpdateDialog" tabindex="-1" aria-labelledby="refundUpdateDialogTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" class="modal-content" id="refundUpdateForm">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h2 class="modal-title h5" id="refundUpdateDialogTitle">Refund Update</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="detail-grid mb-3">
                    <div class="detail-item"><span>Product</span><span id="refundUpdateItem"></span></div>
                    <div class="detail-item"><span>Refund amount</span><span id="refundUpdateAmount"></span></div>
                </div>
                <label for="refundUpdateStatus" class="form-label">Refund Status <span class="required-mark">*</span></label>
                <select name="refund_status" id="refundUpdateStatus" class="form-select" required>
                    <option value="{{ \App\Models\PurchaseReturn::REFUND_PENDING }}" selected>Refund Pending</option>
                    <option value="{{ \App\Models\PurchaseReturn::REFUND_PAID }}">Refund Paid</option>
                </select>
                <div class="form-text">Choose Refund Paid only after the money has been handed to the customer. The current date and time will be saved.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-shop">Save</button>
            </div>
        </form>
    </div>
</div>

(function () {
    const body = document.body;
    const sidebarToggle = document.getElementById('sidebarToggle');
    const mobileToggle = document.getElementById('mobileSidebarToggle');
    const overlay = document.getElementById('sidebarOverlay');

    if (localStorage.getItem('sidebar-collapsed') === '1') {
        body.classList.add('sidebar-collapsed');
    }

    sidebarToggle?.addEventListener('click', function () {
        body.classList.toggle('sidebar-collapsed');
        localStorage.setItem('sidebar-collapsed', body.classList.contains('sidebar-collapsed') ? '1' : '0');
    });

    function closeMobile() {
        body.classList.remove('sidebar-open');
    }

    mobileToggle?.addEventListener('click', function () {
        body.classList.toggle('sidebar-open');
    });

    overlay?.addEventListener('click', closeMobile);

    document.querySelectorAll('.app-content .table').forEach(function (table) {
        const labels = Array.from(table.querySelectorAll('thead th')).map(function (header) {
            return header.textContent.trim();
        });

        table.querySelectorAll('tbody tr, tfoot tr').forEach(function (row) {
            if (row.cells.length !== labels.length || row.querySelector('.empty-state')) {
                return;
            }

            Array.from(row.cells).forEach(function (cell, index) {
                cell.setAttribute('data-label', labels[index]);
            });
        });

        table.classList.add('table-stacked');
    });

    const dialog = document.getElementById('confirmDialog');
    let waitingForm = null;

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const message = form.getAttribute('data-confirm');

            if (!dialog || !window.bootstrap) {
                if (!window.confirm(message)) {
                    event.preventDefault();
                }
                return;
            }

            event.preventDefault();
            waitingForm = form;
            document.getElementById('confirmDialogText').textContent = message;
            bootstrap.Modal.getOrCreateInstance(dialog).show();
        });
    });

    document.getElementById('confirmDialogYes')?.addEventListener('click', function () {
        const form = waitingForm;
        waitingForm = null;
        this.disabled = true;
        form?.submit();
    });

    dialog?.addEventListener('hidden.bs.modal', function () {
        waitingForm = null;
    });

    const returnDialog = document.getElementById('purchaseReturnDialog');
    const returnForm = document.getElementById('purchaseReturnForm');
    const refundStatus = document.getElementById('purchaseReturnRefundStatus');

    document.querySelectorAll('[data-purchase-return]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!returnDialog || !returnForm || !window.bootstrap) {
                return;
            }

            returnForm.action = button.dataset.action;
            document.getElementById('purchaseReturnCustomer').textContent = button.dataset.customer;
            document.getElementById('purchaseReturnItem').textContent = button.dataset.item;
            document.getElementById('purchaseReturnSaleDate').textContent = button.dataset.saleDate;
            document.getElementById('purchaseReturnTotal').textContent = button.dataset.total;
            document.getElementById('purchaseReturnPaid').textContent = button.dataset.paid;
            document.getElementById('purchaseReturnOutstanding').textContent = button.dataset.outstanding;
            document.getElementById('purchaseReturnRefund').textContent = button.dataset.refund;

            refundStatus.innerHTML = button.dataset.refundRequired === '1'
                ? '<option value="pending">Refund pending</option><option value="paid">Refund paid</option>'
                : '<option value="not_applicable">No refund required</option>';

            bootstrap.Modal.getOrCreateInstance(returnDialog).show();
        });
    });

    returnDialog?.addEventListener('hidden.bs.modal', function () {
        returnForm?.reset();
    });

    const refundDialog = document.getElementById('refundUpdateDialog');
    const refundForm = document.getElementById('refundUpdateForm');

    document.querySelectorAll('[data-refund-update]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!refundDialog || !refundForm || !window.bootstrap) {
                return;
            }

            refundForm.reset();
            refundForm.action = button.dataset.action;
            document.getElementById('refundUpdateItem').textContent = button.dataset.item;
            document.getElementById('refundUpdateAmount').textContent = button.dataset.refund;
            bootstrap.Modal.getOrCreateInstance(refundDialog).show();
        });
    });

    const scheduleDialog = document.getElementById('scheduleEditDialog');
    const scheduleForm = document.getElementById('scheduleEditForm');
    const scheduleCount = document.getElementById('scheduleEditCount');
    const schedulePreview = document.getElementById('scheduleEditPreview');
    let scheduleBalance = 0;
    let scheduleOldCount = 0;
    let scheduleOldAmount = 0;

    function setScheduleText(id, value) {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = value;
        }
    }

    function updateSchedulePreview() {
        if (!schedulePreview || !scheduleCount) {
            return;
        }

        const count = parseInt(scheduleCount.value || '0', 10);
        if (count <= 0 || scheduleBalance <= 0) {
            schedulePreview.hidden = true;
            return;
        }

        const base = Math.ceil(scheduleBalance / count);
        const last = scheduleBalance - (base * (count - 1));
        schedulePreview.hidden = false;

        if (document.getElementById('scheduleEditPreviousCount')) {
            setScheduleText('scheduleEditPreviousCount', scheduleOldCount);
            setScheduleText('scheduleEditNewCount', count);
            setScheduleText('scheduleEditPreviousAmount', 'Rs. ' + scheduleOldAmount.toLocaleString());
            setScheduleText('scheduleEditNewAmount', 'Rs. ' + base.toLocaleString()
                + (count > 1 ? ' (last: Rs. ' + last.toLocaleString() + ')' : ''));
            setScheduleText('scheduleEditSummaryBalance', 'Rs. ' + scheduleBalance.toLocaleString());
        } else {
            schedulePreview.textContent = 'New installment amount: Rs. ' + base.toLocaleString()
                + (count > 1 ? ' (last installment: Rs. ' + last.toLocaleString() + ')' : '');
        }
    }

    document.querySelectorAll('[data-schedule-edit]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!scheduleDialog || !scheduleForm || !window.bootstrap) {
                return;
            }

            scheduleForm.action = button.dataset.action;
            scheduleBalance = parseInt(button.dataset.balance || '0', 10);
            scheduleOldCount = parseInt(button.dataset.currentCount || '0', 10);
            scheduleOldAmount = parseInt(button.dataset.oldInstallment || '0', 10);
            setScheduleText('scheduleEditCustomer', button.dataset.customer);
            setScheduleText('scheduleEditItem', button.dataset.item);
            setScheduleText('scheduleEditTotal', 'Rs. ' + parseInt(button.dataset.total || '0', 10).toLocaleString());
            setScheduleText('scheduleEditPaid', 'Rs. ' + parseInt(button.dataset.paid || '0', 10).toLocaleString());
            setScheduleText('scheduleEditBalance', 'Rs. ' + scheduleBalance.toLocaleString());
            setScheduleText('scheduleEditPaidCount', button.dataset.paidCount);
            setScheduleText('scheduleEditCurrentCount', button.dataset.currentCount);
            scheduleCount.value = button.dataset.currentCount;
            updateSchedulePreview();
            bootstrap.Modal.getOrCreateInstance(scheduleDialog).show();
        });
    });

    scheduleCount?.addEventListener('input', updateSchedulePreview);

    document.querySelectorAll('[data-schedule-count]').forEach(function (button) {
        button.addEventListener('click', function () {
            scheduleCount.value = button.dataset.scheduleCount;
            updateSchedulePreview();
        });
    });

    scheduleDialog?.addEventListener('hidden.bs.modal', function () {
        scheduleForm?.reset();
        if (schedulePreview) {
            schedulePreview.hidden = true;
        }
    });
})();

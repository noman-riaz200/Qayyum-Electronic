<x-layouts.app title="New Sale">
    <x-page-header title="New sale / installment plan" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'New Sale']]" />

    <form method="POST" action="{{ route('sales.store') }}" id="saleForm">
        @csrf

        <x-form-section title="Select customer">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="customer_id">Customer <span class="required-mark">*</span></label>
                    <select name="customer_id" id="customer_id" class="form-select @error('customer_id') is-invalid @enderror" required>
                        <option value="">Select a customer</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) old('customer_id', $selectedCustomer?->id) === (string) $customer->id)>
                                Khata No: {{ $customer->khata_number }} | Name: {{ $customer->name }} | Phone: {{ $customer->phone }} | CNIC: {{ \App\Support\Format::cnic($customer->cnic) }}
                            </option>
                        @endforeach
                    </select>
                    <div id="customer_details" class="form-text text-break"></div>
                    @error('customer_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="guarantor_id">Guarantor</label>
                    <select name="guarantor_id" id="guarantor_id" class="form-select @error('guarantor_id') is-invalid @enderror">
                        <option value="">Select a guarantor</option>
                        <option value="new" @selected(old('guarantor_id') === 'new')>Add a new guarantor</option>
                    </select>
                    <div id="guarantor_details" class="form-text text-break"></div>
                    @error('guarantor_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
            </div>

            <div id="newGuarantorBox" class="form-section mb-0" hidden>
                <h3 class="form-section-title">New guarantor</h3>
                <div class="row">
                    <div class="col-md-6"><x-form.input name="new_guarantor_name" label="Guarantor name" /></div>
                    <div class="col-md-6"><x-form.input name="new_guarantor_father_name" label="Father's name" /></div>
                    <div class="col-md-6"><x-form.input name="new_guarantor_cnic" label="CNIC" class="num" dir="ltr" /></div>
                    <div class="col-md-6"><x-form.input name="new_guarantor_phone" label="Phone" class="num" dir="ltr" /></div>
                    <div class="col-md-6"><x-form.input name="new_guarantor_occupation" label="Occupation" /></div>
                    <div class="col-md-6"><x-form.input name="new_guarantor_work_address" label="Work address" /></div>
                    <div class="col-12"><x-form.textarea name="new_guarantor_address" label="Address" /></div>
                </div>
            </div>
        </x-form-section>

        <x-form-section title="Item details">
            <div class="row">
                <div class="col-md-6">
                    <x-form.input name="sale_date" label="Sale date" type="date" :value="old('sale_date', now()->toDateString())" required />
                </div>
                <div class="col-md-6">
                    <x-form.input name="item_name" label="Item name" required placeholder="e.g. Fridge, motorcycle" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="engine_chassis_number" label="Engine / chassis number" class="num" dir="ltr" />
                </div>
            </div>
        </x-form-section>

        <x-form-section title="Payment details">
            <div class="row">
                <div class="col-md-6">
                    <x-form.input name="total_amount" label="Total amount" type="number" min="1" step="1" required />
                </div>
                <div class="col-md-6">
                    <x-form.input name="advance_amount" label="Advance" type="number" min="0" step="1" value="0" required />
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Remaining amount</label>
                    <input type="text" id="remaining_amount" class="form-control" value="0" readonly>
                </div>
            </div>
        </x-form-section>

        <x-form-section title="Installment schedule">
            <div class="row">
                <div class="col-md-6">
                    <x-form.input name="number_of_installments" label="Number of installments" type="number" min="1" step="1" required />
                </div>
                <div class="col-md-6">
                    <x-form.input name="installment_amount" label="Installment amount" type="number" min="1" step="1" required />
                </div>
                <div class="col-md-6 mb-3 d-flex align-items-end">
                    <button type="button" class="btn btn-outline-secondary w-100" id="fillInstallment">Split remaining amount across installments</button>
                </div>
                <div class="col-md-6">
                    <x-form.input name="first_due_date" label="First installment date" type="date" :value="old('first_due_date', now()->addMonth()->toDateString())" required />
                </div>
                <div class="col-md-6">
                    <x-form.input name="late_penalty_percent" label="Late penalty percent" type="number" min="0" max="100" :value="old('late_penalty_percent', $defaultPenalty)" required />
                </div>
                <div class="col-12">
                    <x-form.textarea name="notes" label="Notes" />
                </div>
            </div>
            <div id="installmentWarning" class="alert alert-warning" hidden></div>
        </x-form-section>

        <div class="form-actions">
            <button type="submit" class="btn btn-shop">Save sale</button>
            <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Back</a>
        </div>
    </form>

    <script>
        const customers = @json($customerOptions);

        const customerSelect = document.getElementById('customer_id');
        const guarantorSelect = document.getElementById('guarantor_id');
        const newBox = document.getElementById('newGuarantorBox');
        const totalInput = document.getElementById('total_amount');
        const advanceInput = document.getElementById('advance_amount');
        const remainingInput = document.getElementById('remaining_amount');
        const countInput = document.getElementById('number_of_installments');
        const installmentInput = document.getElementById('installment_amount');
        const warning = document.getElementById('installmentWarning');

        function showSelectedDetails(select, detailsId) {
            const option = select.selectedOptions[0];
            const isRecord = option && option.value !== '' && option.value !== 'new';
            document.getElementById(detailsId).textContent = isRecord ? option.textContent.trim() : '';
        }

        function currentCustomer() {
            return customers.find(c => String(c.id) === String(customerSelect.value));
        }

        function fillGuarantors() {
            const selected = guarantorSelect.value || @json(old('guarantor_id'));
            const customer = currentCustomer();
            guarantorSelect.innerHTML = '<option value="">Select a guarantor</option>';
            if (customer) {
                customer.guarantors.forEach(g => {
                    const option = document.createElement('option');
                    option.value = g.id;
                    option.textContent = 'Name: ' + g.name + ' | Phone: ' + (g.phone || '—') + ' | CNIC: ' + g.cnic;
                    guarantorSelect.appendChild(option);
                });
            }
            const addNew = document.createElement('option');
            addNew.value = 'new';
            addNew.textContent = 'Add a new guarantor';
            guarantorSelect.appendChild(addNew);
            if (selected) {
                guarantorSelect.value = selected;
            } else if (customer && customer.guarantors.length) {
                guarantorSelect.value = customer.guarantors[0].id;
            }
            toggleNewGuarantor();
        }

        function toggleNewGuarantor() {
            newBox.hidden = guarantorSelect.value !== 'new';
            showSelectedDetails(customerSelect, 'customer_details');
            showSelectedDetails(guarantorSelect, 'guarantor_details');
        }

        function updateMoney() {
            const total = parseInt(totalInput.value || '0', 10);
            const advance = parseInt(advanceInput.value || '0', 10);
            const remaining = Math.max(total - advance, 0);
            remainingInput.value = remaining;

            const count = parseInt(countInput.value || '0', 10);
            const installment = parseInt(installmentInput.value || '0', 10);
            if (remaining > 0 && count > 0 && installment > 0) {
                const planned = installment * count;
                const diff = planned - remaining;
                if (diff !== 0) {
                    warning.hidden = false;
                    warning.textContent = 'The installments do not match the remaining amount exactly. Difference: Rs. ' + diff + '. The last installment will be adjusted automatically.';
                } else {
                    warning.hidden = true;
                }
            } else {
                warning.hidden = true;
            }
        }

        customerSelect.addEventListener('change', fillGuarantors);
        guarantorSelect.addEventListener('change', toggleNewGuarantor);
        [totalInput, advanceInput, countInput, installmentInput].forEach(el => el.addEventListener('input', updateMoney));

        document.getElementById('fillInstallment').addEventListener('click', function () {
            const remaining = parseInt(remainingInput.value || '0', 10);
            const count = parseInt(countInput.value || '0', 10);
            if (remaining > 0 && count > 0) {
                installmentInput.value = Math.ceil(remaining / count);
                updateMoney();
            }
        });

        fillGuarantors();
        updateMoney();
    </script>
</x-layouts.app>

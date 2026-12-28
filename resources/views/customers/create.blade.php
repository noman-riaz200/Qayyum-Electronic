<x-layouts.app title="New customer">
    <x-page-header title="New customer" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Customers', 'url' => route('customers.index')], ['label' => 'New customer']]" />

    <form method="POST" action="{{ route('customers.store') }}">
        @csrf

        @include('customers._fields')

        <x-form-section title="Guarantor information">
            <div class="row">
                <div class="col-md-6">
                    <x-form.input name="guarantor_name" label="Guarantor name" required placeholder="Guarantor's full name" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="guarantor_father_name" label="Guarantor father's name" placeholder="Father's name" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="guarantor_cnic" label="Guarantor CNIC" hint="Optional, 13 digits" placeholder="3520212345671" class="num" dir="ltr" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="guarantor_phone" label="Guarantor phone" required placeholder="03001234567" class="num" dir="ltr" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="guarantor_occupation" label="Guarantor occupation" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="guarantor_work_address" label="Guarantor work address" />
                </div>
                <div class="col-12">
                    <x-form.textarea name="guarantor_address" label="Guarantor address" />
                </div>
            </div>
        </x-form-section>

        <div class="form-actions">
            <button type="submit" class="btn btn-shop">Save</button>
            <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Back</a>
        </div>
    </form>
</x-layouts.app>

<x-form-section title="Customer information">
    <div class="row">
        <div class="col-md-6">
            <x-form.input name="khata_number" label="Khata number" :value="isset($customer) ? $customer->khata_number : ($suggestedKhata ?? null)" required placeholder="e.g. 501" class="num" dir="ltr" />
        </div>
        <div class="col-md-6">
            <x-form.input name="name" label="Name" :value="($customer ?? null)?->name ?? null" required placeholder="Customer's full name" />
        </div>
    </div>
</x-form-section>

<x-form-section title="Personal information">
    <div class="row">
        <div class="col-md-6">
            <x-form.input name="father_name" label="Father's name" :value="($customer ?? null)?->father_name ?? null" placeholder="Father's name" />
        </div>
        <div class="col-md-6">
            <x-form.input name="cnic" label="CNIC" :value="($customer ?? null)?->cnic ?? null" required hint="13 digits, with or without dashes" placeholder="3520212345671" class="num" dir="ltr" />
        </div>
        <div class="col-md-6">
            <x-form.input name="occupation" label="Occupation" :value="($customer ?? null)?->occupation ?? null" placeholder="e.g. Shopkeeper" />
        </div>
        <div class="col-md-6">
            <x-form.input name="shop_or_work_address" label="Work address" :value="($customer ?? null)?->shop_or_work_address ?? null" placeholder="Shop or office address" />
        </div>
    </div>
</x-form-section>

<x-form-section title="Contact information">
    <div class="row">
        <div class="col-md-6">
            <x-form.input name="phone" label="Phone" :value="($customer ?? null)?->phone ?? null" required hint="e.g. 03001234567" placeholder="03001234567" class="num" dir="ltr" />
        </div>
        <div class="col-12">
            <x-form.textarea name="address" label="Address" :value="($customer ?? null)?->address ?? null" placeholder="Full home address" />
        </div>
    </div>
</x-form-section>

<x-form-section title="Additional notes">
    <x-form.textarea name="notes" label="Notes" :value="($customer ?? null)?->notes ?? null" placeholder="Write any special note here" />
</x-form-section>

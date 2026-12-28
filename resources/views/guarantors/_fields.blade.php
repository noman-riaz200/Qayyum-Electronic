<div class="row">
    <div class="col-md-6">
        <x-form.input name="name" label="Guarantor name" :value="$guarantor->name ?? null" required />
    </div>
    <div class="col-md-6">
        <x-form.input name="father_name" label="Father's name" :value="$guarantor->father_name ?? null" />
    </div>
    <div class="col-md-6">
        <x-form.input name="cnic" label="CNIC" :value="$guarantor->cnic ?? null" class="num" dir="ltr" />
    </div>
    <div class="col-md-6">
        <x-form.input name="phone" label="Phone" :value="$guarantor->phone ?? null" required class="num" dir="ltr" />
    </div>
    <div class="col-md-6">
        <x-form.input name="occupation" label="Occupation" :value="$guarantor->occupation ?? null" />
    </div>
    <div class="col-md-6">
        <x-form.input name="work_address" label="Work address" :value="$guarantor->work_address ?? null" />
    </div>
    <div class="col-12">
        <x-form.textarea name="address" label="Address" :value="$guarantor->address ?? null" />
    </div>
</div>

<x-layouts.app title="Edit sale">
    <x-page-header title="Edit sale" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => $sale->item_name, 'url' => route('sales.show', $sale)], ['label' => 'Edit']]" />

    <form method="POST" action="{{ route('sales.update', $sale) }}">
        @csrf
        @method('PUT')

        <x-form-section title="Sale information" hint="Amount and schedule cannot be changed after the sale is saved.">
            <p class="mb-3">Customer: {{ $sale->customer->name }} — Khata <span class="num" dir="ltr">{{ $sale->customer->khata_number }}</span></p>
            <div class="row">
                <div class="col-md-6">
                    <x-form.input name="item_name" label="Item name" :value="$sale->item_name" required />
                </div>
                <div class="col-md-6">
                    <x-form.input name="engine_chassis_number" label="Engine / chassis number" :value="$sale->engine_chassis_number" class="num" dir="ltr" />
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="guarantor_id">Guarantor</label>
                    <select name="guarantor_id" id="guarantor_id" class="form-select">
                        <option value="">No guarantor</option>
                        @foreach ($sale->customer->guarantors as $guarantor)
                            <option value="{{ $guarantor->id }}" @selected((string) old('guarantor_id', $sale->guarantor_id) === (string) $guarantor->id)>
                                {{ $guarantor->name }} — {{ $guarantor->phone }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <x-form.input name="late_penalty_percent" label="Late penalty percent" type="number" :value="$sale->late_penalty_percent" required />
                </div>
                <div class="col-12">
                    <x-form.textarea name="notes" label="Notes" :value="$sale->notes" />
                </div>
            </div>
        </x-form-section>

        <div class="form-actions">
            <button type="submit" class="btn btn-shop">Save changes</button>
            <a href="{{ route('sales.show', $sale) }}" class="btn btn-outline-secondary">Back</a>
        </div>
    </form>
</x-layouts.app>

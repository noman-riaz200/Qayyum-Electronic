<x-layouts.app title="Settings">
    <x-page-header title="Settings" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Settings']]">
        <x-slot:actions>
            <a href="{{ route('activity.index') }}" class="btn btn-outline-secondary">Activity log</a>
            <a href="{{ route('password.edit') }}" class="btn btn-outline-secondary">Change password</a>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <x-form-section title="Shop information">
            <div class="row">
                <div class="col-md-6">
                    <x-form.input name="shop_name" label="Shop name" :value="$shopName" required />
                </div>
                <div class="col-md-6">
                    <x-form.input name="shop_phones" label="Phone numbers" :value="$shopPhones" required class="num" dir="ltr" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="shop_whatsapp" label="WhatsApp Contact Number" type="tel" :value="$shopWhatsapp" placeholder="03XXXXXXXXX" hint="Opens from the WhatsApp buttons on the public website. Leave empty to hide them." class="num" dir="ltr" inputmode="tel" maxlength="20" />
                </div>
                <div class="col-12">
                    <x-form.input name="shop_address" label="Address" :value="$shopAddress" required />
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="shop_logo">Shop logo</label>
                    @if ($logoPath)
                        <div class="mb-2">
                            <img src="{{ asset('storage/'.$logoPath) }}" alt="{{ $shopName }}" class="shop-logo">
                        </div>
                    @endif
                    <input type="file" name="shop_logo" id="shop_logo" class="form-control @error('shop_logo') is-invalid @enderror" accept=".jpg,.jpeg,.png,.webp">
                    @error('shop_logo')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </x-form-section>

        <x-form-section title="Receipt and penalty">
            <div class="row">
                <div class="col-md-6">
                    <x-form.input name="receipt_prefix" label="Receipt prefix" :value="$receiptPrefix" required class="num" dir="ltr" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="default_penalty_percent" label="Default late penalty percent" type="number" :value="$defaultPenalty" required />
                </div>
            </div>
        </x-form-section>

        <x-form-section title="Agreement terms">
            <x-form.textarea name="agreement_terms" label="Agreement terms" :value="$terms" rows="10" required />
        </x-form-section>

        <x-form-section title="WhatsApp message" hint="The system does not send messages. Placeholders: {customer_name}, {amount}, {due_date}">
            <x-form.textarea name="whatsapp_message" label="WhatsApp message" :value="$whatsappMessage" rows="5" required />
        </x-form-section>

        <div class="form-actions">
            <button type="submit" class="btn btn-shop">Save</button>
        </div>
    </form>
</x-layouts.app>

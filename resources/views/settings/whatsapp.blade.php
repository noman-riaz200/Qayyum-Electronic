<x-layouts.app title="WhatsApp message">
    <x-page-header title="WhatsApp reminder" :crumbs="[['label' => 'Settings', 'url' => route('settings.edit')], ['label' => 'WhatsApp']]" />
    <div class="alert alert-warning">
        The system does not send any message. The shopkeeper opens the link and sends it.
        Placeholders: <code>{customer_name}</code>, <code>{amount}</code>, <code>{due_date}</code>
    </div>
    <form method="POST" action="{{ route('settings.whatsapp.update') }}">
        @csrf
        @method('PUT')
        <x-form-section title="Message">
            <x-form.textarea name="whatsapp_message" label="Message" :value="$message" rows="6" required />
        </x-form-section>
        <div class="form-actions">
            <button type="submit" class="btn btn-shop">Save</button>
        </div>
    </form>
</x-layouts.app>

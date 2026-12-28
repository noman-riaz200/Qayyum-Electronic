<x-layouts.app title="Agreement terms">
    <x-page-header title="Agreement terms" :crumbs="[['label' => 'Settings', 'url' => route('settings.edit')], ['label' => 'Terms']]" />
    <div class="alert alert-warning">
        This text is a sample. The shop owner should read it and write their own terms.
    </div>
    <form method="POST" action="{{ route('settings.terms.update') }}">
        @csrf
        @method('PUT')
        <x-form-section title="Terms">
            <x-form.textarea name="agreement_terms" label="Terms" :value="$terms" rows="12" required />
        </x-form-section>
        <div class="form-actions">
            <button type="submit" class="btn btn-shop">Save</button>
        </div>
    </form>
</x-layouts.app>

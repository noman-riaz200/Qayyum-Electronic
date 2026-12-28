<x-layouts.app title="Change password">
    <x-page-header title="Change password" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Settings', 'url' => route('settings.edit')], ['label' => 'Password']]" />

    <form method="POST" action="{{ route('password.update') }}" style="max-width: 560px;">
        @csrf
        @method('PUT')
        <x-form-section title="New password">
            <x-form.input name="current_password" label="Current password" type="password" required />
            <x-form.input name="password" label="New password" type="password" required hint="At least 10 characters, with upper and lower case, a number, and a symbol." />
            <x-form.input name="password_confirmation" label="Confirm new password" type="password" required />
        </x-form-section>
        <div class="form-actions">
            <button type="submit" class="btn btn-shop">Save</button>
        </div>
    </form>
</x-layouts.app>

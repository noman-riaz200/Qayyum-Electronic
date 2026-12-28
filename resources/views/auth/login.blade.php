<x-layouts.guest title="Log in">
    <h2 class="guest-title"><span lang="ur">دکاندار لاگ اِن</span>Shopkeeper login</h2>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-form.input name="email" label="Email" type="email" required placeholder="shop@example.com" icon="mail" autocomplete="username" class="num" dir="ltr" />
        <x-form.input name="password" label="Password" type="password" icon="lock" autocomplete="current-password" required />
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
            <label class="form-check-label" for="remember">Remember me</label>
        </div>
        <button type="submit" class="btn btn-shop w-100"><x-icon name="login" />Log in</button>
    </form>
</x-layouts.guest>

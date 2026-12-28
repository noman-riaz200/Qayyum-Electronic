<?php

namespace App\Providers;

use App\View\Composers\AlertBellComposer;
use App\View\Composers\ShopBrandComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer('components.layouts.app', AlertBellComposer::class);
        View::composer(['components.layouts.app', 'components.layouts.guest'], ShopBrandComposer::class);

        Password::defaults(fn () => Password::min(10)->mixedCase()->numbers()->symbols());
    }
}

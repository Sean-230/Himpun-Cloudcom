<?php

namespace App\Providers;

use App\Support\Access;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        // The layout needs the current person and role.
        View::composer('layouts.app', fn ($view) => $view->with('me', Access::me()));
    }
}

<?php

namespace App\Providers;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('admin', fn (User $user) => (bool) $user->is_admin);
        View::composer('site.pages.*', function ($view) {
            $view->with('site', $view->getData()['site'] ?? SiteSetting::current());
        });
        View::composer('admin.*', function ($view) {
            $view->with('sections', __('admin.sections'));
        });
    }
}

<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        // Gates: yes/no permissions that aren't about one record (policies are per record).
        // A customer export holds every customer's IC number, phone and address: admins only.
        Gate::define('export-customers', fn (User $user) => $user->isAdmin());
        Gate::define('export-tickets', fn (User $user) => $user->hasRole(Role::Admin, Role::Support));
        // The local AI model is slow and shared: at most 10 AI requests a minute per person.
        RateLimiter::for('ai', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));

        Gate::define('view-reports', fn (User $user) => Gate::forUser($user)->any(['export-customers', 'export-tickets']));
    }
}

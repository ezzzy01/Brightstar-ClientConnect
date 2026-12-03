<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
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
        // IC numbers (MyKad) contain a date of birth, so they are the most sensitive field here:
        // only admins see them in full or change a saved one. Everyone else sees the last 4.
        Gate::define('view-sensitive-data', fn (User $user) => $user->isAdmin());
        // The local AI model is slow and shared: at most 10 AI requests a minute per person.
        RateLimiter::for('ai', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));

        Gate::define('view-reports', fn (User $user) => Gate::forUser($user)->any(['export-customers', 'export-tickets']));

        // Strict mode, in the test suite only: lazy loading a relationship on a model that came
        // from a list (the N+1 problem), filling a column that isn't fillable, or reading a column
        // that wasn't selected all throw an error there, so the tests and CI fail instead of the
        // mistake slipping through. The running app is not affected, so it can't crash a demo.
        Model::shouldBeStrict($this->app->runningUnitTests());
    }
}

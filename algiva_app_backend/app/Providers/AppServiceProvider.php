<?php

namespace App\Providers;

use App\Master\Catalog;
use App\Policies\EntryPolicy;
use App\Policies\MasterPolicy;
use App\Psb\Entry;
use Illuminate\Auth\Notifications\ResetPassword;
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
        Gate::policy(Entry::class, EntryPolicy::class);
        Gate::policy(Catalog::class, MasterPolicy::class);
        config(['sanctum.guard' => []]);
        // Browser requests share the Nuxt server's address. Keep separate budgets per action and email.
        RateLimiter::for('account', function (Request $request) {
            $action = $request->path();
            $email = $request->input('email');
            $key = hash('sha256', is_string($email) ? strtolower($email) : '');

            return [
                Limit::perMinute(120)->by($action.'|'.$request->ip()),
                Limit::perMinute($request->is('api/v1/login') ? 10 : 5)->by($action.'|'.$key),
            ];
        });
        ResetPassword::createUrlUsing(fn ($user, $token) => rtrim(config('auth.frontend_url'), '/').'/reset-password#'.http_build_query(['token' => $token, 'email' => $user->email]));
    }
}

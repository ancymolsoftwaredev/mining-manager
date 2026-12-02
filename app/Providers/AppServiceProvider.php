<?php

namespace App\Providers;

use App\Models\MinerAuditLog;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->letters()->numbers()->uncompromised()
            : Password::min(8));

        $this->configureRateLimiting();

        // Topbar notification bell: latest audit entries for the signed-in user.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();

            $view->with('notifications', $user
                ? MinerAuditLog::visibleTo($user)->with('miner:id,name')->latest('id')->limit(5)->get()
                : collect());
            $view->with('unreadCount', $user
                ? MinerAuditLog::visibleTo($user)->where('created_at', '>=', now()->subDay())->count()
                : 0);
        });
    }

    private function configureRateLimiting(): void
    {
        $limits = config('mining.rate_limits');

        // Keyed on email + IP: one attacker can't lock out a user from
        // everywhere, and one IP can't spray a single account.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute($limits['login'])
            ->by(Str::lower((string) $request->input('email')).'|'.$request->ip()));

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute($limits['two_factor'])
            ->by($request->session()->get('login.id').'|'.$request->ip()));

        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));

        RateLimiter::for('pool-update', fn (Request $request) => Limit::perMinute($limits['pool_update'])
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('miner-create', fn (Request $request) => Limit::perMinute($limits['miner_create'])
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('avatar-upload', fn (Request $request) => Limit::perMinute($limits['avatar_upload'])
            ->by($request->user()?->id ?: $request->ip()));
    }
}

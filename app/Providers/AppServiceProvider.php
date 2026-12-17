<?php

namespace App\Providers;

use App\Models\AppSetting;
use App\Services\CustomTwoFactorAuthenticationProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider as TwoFactorAuthenticationProviderContract;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();

        $this->app->singleton(TwoFactorAuthenticationProviderContract::class, function ($app) {
            return new CustomTwoFactorAuthenticationProvider(
                $app->make(Google2FA::class),
                $app->make(CacheRepository::class)
            );
        });
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);
        DB::prohibitDestructiveCommands($this->app->isProduction());

        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Paginator::useBootstrapFive();

        if ($this->app->environment('production') || request()->isSecure()) {
            URL::forceScheme('https');
        }

        Fortify::confirmPasswordView('auth.confirm-password');
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)
            ->by($request->session()->get('login.id').'|'.$request->ip()));

        Password::defaults(function () {
            $rule = Password::min(8)->letters()->numbers();

            return $this->app->isProduction()
                ? $rule->mixedCase()
                : $rule;
        });

        if (! $this->app->runningUnitTests()) {
            AppSetting::applySystemConfig();
        }
    }
}

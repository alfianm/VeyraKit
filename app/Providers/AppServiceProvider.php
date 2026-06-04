<?php

namespace App\Providers;

use App\Models\AppSetting;
use App\Support\Access;
use App\Support\Builder\BuilderNavigation;
use App\Support\LoginEventRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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
        $this->configureDefaults();
        $this->configureEventListeners();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        if (! app()->runningInConsole()) {
            Access::syncWhenReady();
            BuilderNavigation::syncCoreMenusWhenReady();
            BuilderNavigation::syncGeneratedResourceMenusWhenReady();
            AppSetting::applyRuntimeConfiguration();
        }

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    protected function configureEventListeners(): void
    {
        Event::listen(Login::class, [LoginEventRecorder::class, 'login']);
        Event::listen(Logout::class, [LoginEventRecorder::class, 'logout']);
    }
}

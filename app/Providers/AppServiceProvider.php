<?php

namespace App\Providers;

use App\View\Composers\NotificationBellComposer;
use App\View\Composers\TeacherCourseComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('manta-ai', function (Request $request): Limit {
            $key = $request->user()
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'ip:'.$request->ip();

            return Limit::perMinute(10)->by($key);
        });
        RateLimiter::for('manta-write', function (Request $request): Limit {
            $key = $request->user()
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'ip:'.$request->ip();

            return Limit::perMinute(30)->by($key);
        });

        View::composer(['layouts.app', 'layouts.registrar-checklist'], NotificationBellComposer::class);
        View::composer('layouts.app', TeacherCourseComposer::class);
    }
}

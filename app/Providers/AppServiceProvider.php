<?php

namespace App\Providers;

use App\Http\Controllers\DisclaimerController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureRateLimiting();

        // The public layout needs to know whether to render the disclaimer gate.
        View::composer('components.site.layout', function ($view) {
            $view->with('showDisclaimerGate', ! DisclaimerController::isAcknowledged(request()));
        });
    }

    private function configureRateLimiting(): void
    {
        // Callback form: 3 per 10 minutes and 20 per day per IP.
        RateLimiter::for('leads', fn (Request $request) => [
            Limit::perMinutes(10, 3)->by('leads:'.$request->ip())->response(
                fn () => redirect()->to(route('home').'#contact')
                    ->withInput()
                    ->withErrors(['lead' => 'Too many requests. Please try again in a few minutes, or call/email us directly.'])
            ),
            Limit::perDay(20)->by('leads-day:'.$request->ip()),
        ]);

        RateLimiter::for('disclaimer', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));
    }
}

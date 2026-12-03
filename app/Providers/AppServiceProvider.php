<?php

namespace App\Providers;

use App\Auth\AuthEventSubscriber;
use App\Http\Controllers\DisclaimerController;
use App\Services\Kra\ApiKraVerification;
use App\Services\Kra\KraVerificationService;
use App\Services\Kra\ManualKraVerification;
use App\Services\OnboardingService;
use App\Services\Otp\LogOtpSender;
use App\Services\Otp\MobileOtpService;
use App\Services\Payments\CefcomManualGateway;
use App\Services\Payments\PaymentGateway;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Spatie\Activitylog\Facades\CauserResolver;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Validation\Rules\Password;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // KYC via KRA: manual (default) or future API integration.
        $this->app->bind(KraVerificationService::class, fn () => match (config('ra.kra.driver')) {
            'api' => new ApiKraVerification,
            default => new ManualKraVerification,
        });

        // Fee collection gateway. Add new implementations of PaymentGateway here (e.g. a CeFCoM API).
        $this->app->bind(PaymentGateway::class, fn ($app) => match (config('ra.payment_gateway')) {
            default => $app->make(CefcomManualGateway::class),
        });

        // One instance per request (its consent-check memo must not outlive the request or a queued job).
        $this->app->scoped(OnboardingService::class);

        // Mobile OTP: null sender = disabled. Register an SMS gateway sender here when available.
        $this->app->bind(MobileOtpService::class, fn () => new MobileOtpService(match (config('ra.mobile_otp.driver')) {
            'log' => new LogOtpSender,
            default => null,
        }));
    }

    public function boot(): void
    {
        if (config('ra.security.force_https')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        Event::subscribe(AuthEventSubscriber::class);

        // Audit log "causer": prefer the admin session, else the client session.
        // An explicit ->causedBy($model|$id) always wins.
        CauserResolver::resolveUsing(fn ($subject = null) => match (true) {
            $subject instanceof Model => $subject,
            $subject !== null => User::find($subject),
            default => Auth::guard('admin')->user() ?? Auth::guard('web')->user(),
        });

        // Record the request IP on every audit-log entry.
        Activity::creating(function (Activity $activity) {
            if (! app()->runningInConsole() || app()->runningUnitTests()) {
                $activity->properties = collect($activity->properties)->put('ip', $activity->properties['ip'] ?? request()->ip());
            }
        });

        // Password policy for clients and admins.
        Password::defaults(fn () => Password::min(10)->letters()->numbers()->max(128));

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

        // Account creation: 5 per hour per IP.
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(5)->by('register:'.$request->ip()));

        // Password-reset emails: 5 per hour per IP and 3 per hour per email address.
        RateLimiter::for('password-reset', fn (Request $request) => [
            Limit::perHour(5)->by('pwreset-ip:'.$request->ip()),
            Limit::perHour(3)->by('pwreset-email:'.strtolower((string) $request->input('email'))),
        ]);

        // Onboarding writes and OTP sends.
        RateLimiter::for('onboarding', fn (Request $request) => Limit::perMinute(20)->by('onb:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('complaints', fn (Request $request) => Limit::perHour(5)->by('cmp:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('downloads', fn (Request $request) => Limit::perMinute(30)->by('dl:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('payments', fn (Request $request) => Limit::perHour(10)->by('pay:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('otp', fn (Request $request) => Limit::perHour(5)->by('otp:'.($request->user()?->id ?: $request->ip())));
    }
}

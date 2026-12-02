<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClientProfileController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RecommendationFileController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\CmsPageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\DisclaimerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubscribeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');

Route::post('/disclaimer/acknowledge', [DisclaimerController::class, 'store'])
    ->middleware('throttle:disclaimer')
    ->name('disclaimer.acknowledge');

Route::post('/callback', [LeadController::class, 'store'])
    ->middleware('throttle:leads')
    ->name('leads.store');

Route::get('/subscribe/{plan:slug}', SubscribeController::class)->name('subscribe');

// Regulatory pages — each has its own linkable URL.
foreach (CmsPageController::ROUTES as $uri => $slug) {
    Route::get('/'.$uri, [CmsPageController::class, 'show'])
        ->defaults('slug', $slug)
        ->name('pages.'.$slug);
}
Route::get('/complaints-status', [CmsPageController::class, 'complaints'])->name('pages.complaints');

/*
|--------------------------------------------------------------------------
| Client portal (expanded in Phases 3–5)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard = subscription status + research (locked state when not subscribed).
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Research report downloads: active subscription + per-file authorisation.
    Route::get('/research/files/{file}', RecommendationFileController::class)
        ->middleware(['subscribed', 'throttle:downloads'])
        ->name('research.files.download');

    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('/my-profile', [ClientProfileController::class, 'show'])->name('profile.kyc');

    Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/new', [ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/complaints', [ComplaintController::class, 'store'])->middleware('throttle:complaints')->name('complaints.store');
    Route::get('/complaints/{complaint:ticket_no}', [ComplaintController::class, 'show'])->name('complaints.show');
});

Route::middleware(['auth', 'verified'])->prefix('onboarding')->name('onboarding.')->controller(OnboardingController::class)->group(function () {
    Route::get('/', 'index')->name('index');

    Route::get('/profile', 'profile')->name('profile');
    Route::get('/kyc', 'kyc')->name('kyc');
    Route::get('/risk-profile', 'risk')->name('risk');
    Route::get('/agreements', 'consents')->name('consents');

    Route::middleware('throttle:onboarding')->group(function () {
        Route::post('/profile', 'saveProfile')->name('profile.save');
        Route::post('/kyc', 'saveKyc')->name('kyc.save');
        Route::post('/risk-profile', 'saveRisk')->name('risk.save');
        Route::post('/agreements', 'saveConsents')->name('consents.save');
        Route::post('/mobile/verify', 'verifyOtp')->name('otp.verify');
    });
    Route::post('/mobile/resend', 'resendOtp')->middleware('throttle:otp')->name('otp.resend');
});

// Plans, checkout & payments
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');

    Route::middleware('onboarded:pay')->group(function () {
        Route::get('/plans/{plan:slug}/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
        Route::post('/plans/{plan:slug}/checkout', [CheckoutController::class, 'store'])
            ->middleware('throttle:payments')
            ->name('checkout.store');
    });

    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::get('/payments/{payment}/proof', [PaymentController::class, 'proof'])->name('payments.proof');
    Route::get('/payments/{payment}/invoice', [PaymentController::class, 'invoice'])->name('payments.invoice');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/other-sessions', [\App\Http\Controllers\OtherSessionsController::class, 'destroy'])
        ->middleware('throttle:6,1')->name('profile.other-sessions.destroy');
});

require __DIR__.'/auth.php';

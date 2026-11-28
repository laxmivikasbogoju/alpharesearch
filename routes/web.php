<?php

use App\Http\Controllers\CmsPageController;
use App\Http\Controllers\DisclaimerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeadController;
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

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

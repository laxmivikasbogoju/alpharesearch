<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\TwoFactorChallenge;
use App\Filament\Pages\Auth\TwoFactorSetup;
use App\Http\Controllers\Admin\AdminFileController;
use App\Http\Middleware\EnsureAdminTwoFactor;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Foundation\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            // Non-obvious path from .env (ADMIN_PATH), e.g. /ra-console
            ->path(config('ra.admin_path'))
            // Separate guard: admin sessions are isolated from client sessions.
            ->authGuard('admin')
            ->login(Login::class)
            ->profile(\App\Filament\Pages\Auth\EditProfile::class, isSimple: false)
            ->brandName(fn () => ra_setting('brand').' · Admin')
            ->colors([
                'primary' => Color::Teal,
                'gray' => Color::Slate,
            ])
            // No external font CDN on admin/auth pages: Inter Variable is self-hosted and
            // loaded by resources/css/admin.css (render hook below).
            ->font('Inter Variable', provider: \Filament\FontProviders\LocalFontProvider::class)
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): HtmlString => app(Vite::class)(['resources/css/admin.css']))
            // No polling: it would keep idle sessions alive past the 30-minute timeout.
            ->databaseNotifications()
            ->databaseNotificationsPolling(null)
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make('Research'),
                NavigationGroup::make('Clients & payments'),
                NavigationGroup::make('Compliance'),
                NavigationGroup::make('System'),
            ])
            ->userMenuItems([
                MenuItem::make()->label('Two-factor authentication')->icon('heroicon-o-shield-check')
                    ->url(fn () => route('filament.admin.2fa.setup')),
                MenuItem::make()->label('View public site')->icon('heroicon-o-globe-alt')->url('/', shouldOpenInNewTab: true),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            ->authenticatedRoutes(function () {
                Route::get('/2fa/setup', TwoFactorSetup::class)->name('2fa.setup');
                Route::get('/2fa/challenge', TwoFactorChallenge::class)->name('2fa.challenge');

                Route::get('/files/payments/{payment}/proof', [AdminFileController::class, 'paymentProof'])->name('files.payment-proof');
                Route::get('/files/payments/{payment}/invoice', [AdminFileController::class, 'invoice'])->name('files.invoice');
                Route::get('/files/research/{file}', [AdminFileController::class, 'researchFile'])->name('files.research');
            })
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                \App\Http\Middleware\LogoutIdleSessions::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureAdminTwoFactor::class,
            ], isPersistent: true);
    }
}

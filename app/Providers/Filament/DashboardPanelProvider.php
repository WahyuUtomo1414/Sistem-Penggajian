<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class DashboardPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('dashboard')
            ->path('dashboard')
            ->viteTheme('resources/css/filament/dashboard/theme.css')
            ->darkMode(false)
            ->brandName(fn (): string => (string) config('app.name', 'PT Bintang Mandiri Cendrawasih'))
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight(fn (): string => auth()->guest() ? '6rem' : '2rem')
            ->favicon(asset('images/bmc-favicon.png'))
            ->login()
            ->profile(isSimple: false)
            ->colors([
                'primary' => [
                    50 => '#fcf3f5',
                    100 => '#f8e4e9',
                    200 => '#f1cbd5',
                    300 => '#e3a1b2',
                    400 => '#cb6a83',
                    500 => '#b03d5c',
                    600 => '#8f1d3f',
                    700 => '#7a1633',
                    800 => '#651029',
                    900 => '#530d22',
                    950 => '#330612',
                ],
            ])
            ->navigationGroups([
                'Operasional',
                'Keuangan',
                'Pribadi',
                'Master Data',
                'Pengguna',
                'Sistem',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}

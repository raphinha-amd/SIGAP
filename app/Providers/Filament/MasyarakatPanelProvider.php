<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Pages\LoginWithNikOrEmail;
use App\Filament\Masyarakat\Pages\Auth\EditProfile;
use App\Filament\Masyarakat\Pages\Auth\Register;
use App\Filament\Masyarakat\Widgets\StatistikLaporanMasyarakat;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class MasyarakatPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('masyarakat')
            ->path('masyarakat')
            ->login(LoginWithNikOrEmail::class)
            ->registration(Register::class)
            ->favicon(asset('asset/favicon.png'))
            ->globalSearch(false)
            ->profile(EditProfile::class)
            ->colors([
                'primary' => Color::Blue,
            ])
            ->discoverResources(in: app_path('Filament/Masyarakat/Resources'), for: 'App\Filament\Masyarakat\Resources')
            ->discoverPages(in: app_path('Filament/Masyarakat/Pages'), for: 'App\Filament\Masyarakat\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Masyarakat/Widgets'), for: 'App\Filament\Masyarakat\Widgets')
            ->widgets([
                StatistikLaporanMasyarakat::class,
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

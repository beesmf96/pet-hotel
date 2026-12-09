<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class HotelOwnerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('hotel-owner')
            ->path('owner')
            ->login(Login::class)
            ->colors([
                // dry-keep: --color-teal in resources/css/tokens.css; PHP cannot read the CSS token.
                'primary' => Color::hex('#0f766e'),
                'gray' => Color::Stone,
            ])
            ->brandName('PetHotel')
            ->brandLogo(fn () => view('filament.brand', ['panel' => 'Owner']))
            ->favicon(asset('favicon.svg'))
            ->darkMode(false)
            ->viteTheme('resources/css/filament/theme.css')
            ->discoverResources(in: app_path('Filament/HotelOwner/Resources'), for: 'App\Filament\HotelOwner\Resources')
            ->databaseNotifications()
            ->discoverPages(in: app_path('Filament/HotelOwner/Pages'), for: 'App\Filament\HotelOwner\Pages')
            ->authGuard('web')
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

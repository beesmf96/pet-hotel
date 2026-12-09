<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\HotelOwner;
use App\Models\PetHotel;
use App\Models\PetHotelFacility;
use App\Models\PetHotelPhoto;
use App\Models\PetHotelPolicy;
use App\Models\PetHotelPricing;
use App\Models\Review;
use App\Observers\PanelAuditObserver;
use App\Support\Dates;
use Filament\Tables\Table;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The breach lookup fails open (a timeout lets the password through),
        // so waiting the default 30 seconds only makes sign-up hang.
        // extend(), not singleton(): ValidationServiceProvider is deferred and
        // would replace a plain binding when it loads.
        $this->app->extend(UncompromisedVerifier::class, fn ($verifier, $app) => new NotPwnedVerifier($app[HttpFactory::class], 5));
    }

    public function boot(): void
    {
        Authenticate::redirectUsing(fn ($request) => '/login');
        RedirectIfAuthenticated::redirectUsing(fn ($request) => '/bookings');

        // One rule for register, reset and change. In production it also
        // refuses passwords from public breaches: only the first five hex
        // digits of the password's SHA-1 leave the server (k-anonymity).
        // Elsewhere it stays offline so tests never call out.
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(8)->uncompromised()
            : Password::min(8));

        // Changes made through either panel are logged (PanelAuditObserver).
        // Owners' day-to-day calendar edits (HotelAvailability) are left out:
        // a 30-night range would be 30 lines, and they are not a security event.
        foreach ([PetHotel::class, PetHotelPricing::class, PetHotelPhoto::class, PetHotelPolicy::class,
            PetHotelFacility::class, HotelOwner::class, Booking::class, Review::class] as $model) {
            $model::observe(PanelAuditObserver::class);
        }

        Table::configureUsing(fn (Table $table) => $table->defaultDateDisplayFormat(Dates::SHORT));

        // The Playwright suite (e2e/) serves the built assets in public/build,
        // even while `bun run dev` has left public/hot behind for the Docker
        // stack. Pointing Vite at a hot file that never exists does that.
        if ($this->app->environment('e2e')) {
            Vite::useHotFile(storage_path('framework/e2e-never-hot'));
        }
    }
}

<?php

namespace App\Filament\Pages\Auth;

use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Filament's own sign-in page, plus a log line when its rate limit locks
 * someone out. The limit throws no event, so without this a run of guesses
 * against an admin account leaves only the failed sign-ins in the log.
 */
class Login extends BaseLogin
{
    protected function getRateLimitedNotification(TooManyRequestsException $exception): ?Notification
    {
        Log::warning('request.throttled', [
            'panel' => Filament::getCurrentPanel()?->getId(),
            'email' => $this->data['email'] ?? null,
            'ip' => request()->ip(),
            'retry_after' => $exception->secondsUntilAvailable,
        ]);

        return parent::getRateLimitedNotification($exception);
    }
}

<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Log;

/**
 * One log line per security event, so a run of failed sign-ins or an
 * unexpected reset can be found afterwards. Context carries who and from
 * where, never a password or token. Covers the customer side and both
 * Filament panels, which fire the same guard events.
 */
class LogAuthEvents
{
    public function handleFailed(Failed $event): void
    {
        Log::warning('auth.failed', [
            // The address tried, not the password, so a targeted attack on one
            // account shows up as repeats of the same email.
            'email' => $event->credentials['email'] ?? null,
            'user_id' => $event->user?->getAuthIdentifier(),
            'guard' => $event->guard,
            'ip' => request()->ip(),
        ]);
    }

    public function handleLogin(Login $event): void
    {
        Log::info('auth.login', [
            'user_id' => $event->user->getAuthIdentifier(),
            'guard' => $event->guard,
            'remember' => $event->remember,
            'ip' => request()->ip(),
        ]);
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        Log::notice('auth.password_reset', [
            'user_id' => $event->user->getAuthIdentifier(),
            'ip' => request()->ip(),
        ]);
    }
}

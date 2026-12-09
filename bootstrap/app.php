<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global rather than web-group, so the two Filament panels — which build
        // their own middleware stacks — are covered too.
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            // Ends a session when the user's password changed since it began
            // (another device, a reset), as the Filament panels already do.
            // OAuth-only accounts have no password and are skipped.
            AuthenticateSession::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Browsers post CSP violation reports without a session or a token.
        $middleware->validateCsrfTokens(except: ['csp-report']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A 429 from the `throttle` middleware is never reported (HTTP
        // exceptions are not), and the middleware fires no event, so a
        // lockout on sign-in or reset would leave no trace. Log it here and
        // return nothing, so the normal 429 response still renders. The
        // email tried is logged, never the password.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            Log::warning('request.throttled', [
                'path' => $request->path(),
                'email' => is_string($request->input('email')) ? $request->input('email') : null,
                'user_id' => $request->user()?->getAuthIdentifier(),
                'ip' => $request->ip(),
                'retry_after' => $e->getHeaders()['Retry-After'] ?? null,
            ]);

            return null;
        });
    })->create();

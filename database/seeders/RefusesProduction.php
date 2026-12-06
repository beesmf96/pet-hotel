<?php

namespace Database\Seeders;

use RuntimeException;

/**
 * For seeders that create sign-in accounts. Every one of them uses the
 * password "password", and the seeded logins are printed in the public docs,
 * so on a live site they would be open doors, an admin among them.
 */
trait RefusesProduction
{
    protected function refuseInProduction(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException(static::class.' creates accounts with known passwords and never runs in production.');
        }
    }
}

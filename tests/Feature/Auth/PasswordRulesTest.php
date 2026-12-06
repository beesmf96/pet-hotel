<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\NotPwnedVerifier;
use ReflectionProperty;
use Tests\TestCase;

/**
 * Register, reset and change share one password rule. In production it also
 * refuses passwords found in public breaches (Have I Been Pwned); elsewhere
 * it never calls out, so tests and local work stay offline.
 */
class PasswordRulesTest extends TestCase
{
    use RefreshDatabase;

    private const BREACHED = 'password123';

    /**
     * Production also turns CSRF checks back on, which tests normally skip;
     * that is not what these tests are about.
     */
    private function actAsProduction(): void
    {
        $this->app['env'] = 'production';
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    /** What the range API returns for the first five hex digits of BREACHED's SHA-1. */
    private function fakeBreachedResponse(): void
    {
        $suffix = substr(strtoupper(sha1(self::BREACHED)), 5);
        Http::fake(['api.pwnedpasswords.com/*' => Http::response($suffix.":1000\r\n0000000000000000000000000000000000A:1")]);
    }

    private function register(string $password)
    {
        return $this->post('/register', [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    public function test_breached_password_is_refused_in_production(): void
    {
        $this->actAsProduction();
        $this->fakeBreachedResponse();

        $this->register(self::BREACHED)->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'ana@example.com']);
    }

    public function test_breached_password_is_refused_on_change_in_production(): void
    {
        $this->actAsProduction();
        $this->fakeBreachedResponse();
        $user = User::factory()->create(['password' => 'old-password-1']);

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'old-password-1',
            'password' => self::BREACHED,
            'password_confirmation' => self::BREACHED,
        ])->assertSessionHasErrors('password');
    }

    public function test_outside_production_no_breach_lookup_is_made(): void
    {
        Http::preventStrayRequests();

        $this->register(self::BREACHED)->assertSessionHasNoErrors();

        Http::assertNothingSent();
    }

    public function test_short_password_is_refused_everywhere(): void
    {
        $this->register('short1')->assertSessionHasErrors('password');
    }

    public function test_breach_lookup_gives_up_after_five_seconds(): void
    {
        $verifier = $this->app->make(UncompromisedVerifier::class);

        $this->assertInstanceOf(NotPwnedVerifier::class, $verifier);
        $this->assertSame(5, (new ReflectionProperty($verifier, 'timeout'))->getValue($verifier));
    }
}

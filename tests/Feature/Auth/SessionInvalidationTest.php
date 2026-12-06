<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A new password ends every other session on the customer side, as the
 * Filament panels already do. Someone who changes a leaked password must not
 * leave the attacker signed in elsewhere.
 */
class SessionInvalidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_changed_elsewhere_signs_this_session_out(): void
    {
        $user = User::factory()->create(['password' => 'old-password-1']);

        $this->signIn($user, 'old-password-1');
        // The first request stores the password hash in the session.
        $this->get('/bookings')->assertOk();

        // Another device changes the password.
        User::whereKey($user->id)->first()->forceFill(['password' => 'new-password-1'])->save();
        // A real next request loads the user afresh; the test app keeps the
        // old instance in the guard unless told to forget it.
        $this->app['auth']->forgetGuards();

        $this->get('/bookings')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_changing_own_password_keeps_this_session(): void
    {
        $user = User::factory()->create(['password' => 'old-password-1']);
        $this->signIn($user, 'old-password-1');
        $this->get('/profile')->assertOk();

        $this->put('/profile/password', [
            'current_password' => 'old-password-1',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertSessionHasNoErrors();

        $this->app['auth']->forgetGuards();
        $this->get('/profile')->assertOk();
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_oauth_only_account_is_not_signed_out(): void
    {
        $user = User::factory()->create(['password' => null, 'google_id' => 'g-1']);

        $this->actingAs($user)->get('/bookings')->assertOk();
        $this->get('/bookings')->assertOk();
    }

    /**
     * A real sign-in, so the session holds the user id. actingAs() only sets
     * the guard, which would hide the behaviour under test.
     */
    private function signIn(User $user, string $password): void
    {
        $this->post('/login', ['email' => $user->email, 'password' => $password])
            ->assertRedirect('/bookings');
    }
}

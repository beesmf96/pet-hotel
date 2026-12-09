<?php

namespace Tests\Feature\Auth;

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Security events leave one log line each, with who and from where, and
 * never the password or token.
 */
class SecurityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_sign_in_is_logged_without_the_password(): void
    {
        Log::spy();
        $user = User::factory()->create(['password' => 'right-password-1']);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password-1']);

        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => $message === 'auth.failed'
            && $context['email'] === $user->email
            && array_key_exists('ip', $context)
            && ! str_contains(json_encode($context), 'wrong-password-1'))->once();
    }

    public function test_sign_in_is_logged(): void
    {
        Log::spy();
        $user = User::factory()->create(['password' => 'right-password-1']);

        $this->post('/login', ['email' => $user->email, 'password' => 'right-password-1']);

        Log::shouldHaveReceived('info')->withArgs(fn (string $message, array $context) => $message === 'auth.login'
            && $context['user_id'] === $user->id)->once();
    }

    public function test_password_reset_is_logged(): void
    {
        Log::spy();
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ]);

        Log::shouldHaveReceived('notice')->withArgs(fn (string $message, array $context) => $message === 'auth.password_reset'
            && $context['user_id'] === $user->id
            && ! str_contains(json_encode($context), $token))->once();
    }

    public function test_lockout_on_a_throttled_route_is_logged(): void
    {
        Log::spy();
        $user = User::factory()->create(['password' => 'right-password-1']);

        foreach (range(1, 6) as $attempt) {
            $response = $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password-1']);
        }

        $response->assertTooManyRequests();
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => $message === 'request.throttled'
            && $context['path'] === 'login'
            && $context['email'] === $user->email
            && array_key_exists('ip', $context)
            && ! str_contains(json_encode($context), 'wrong-password-1'))->once();
    }

    public function test_lockout_on_a_panel_sign_in_is_logged(): void
    {
        Log::spy();
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->admin()->create(['password' => 'right-password-1']);

        foreach (range(1, 6) as $attempt) {
            Livewire::test(Login::class)
                ->fillForm(['email' => $admin->email, 'password' => 'wrong-password-1'])
                ->call('authenticate');
        }

        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => $message === 'request.throttled'
            && $context['panel'] === 'admin'
            && $context['email'] === $admin->email
            && ! str_contains(json_encode($context), 'wrong-password-1'))->once();
    }

    public function test_password_change_is_logged(): void
    {
        Log::spy();
        $user = User::factory()->create(['password' => 'old-password-1']);

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'old-password-1',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ]);

        Log::shouldHaveReceived('notice')->withArgs(fn (string $message, array $context) => $message === 'auth.password_changed'
            && $context['user_id'] === $user->id)->once();
    }
}

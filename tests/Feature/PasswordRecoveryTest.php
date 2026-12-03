<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_both_recovery_pages(): void
    {
        $this->get('/forgot-password')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ForgotPassword'));

        $this->get('/reset-password/sample-token?email=customer@example.com')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ResetPassword')
                ->where('token', 'sample-token')
                ->where('email', 'customer@example.com'));
    }

    public function test_known_email_receives_a_reset_notification_and_unknown_email_gets_neutral_response(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'missing@example.com'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status')
            ->assertSessionMissing('demo_reset_url');
    }

    public function test_local_development_shows_a_working_demo_reset_link(): void
    {
        app()->detectEnvironment(fn () => 'local');
        $this->withoutMiddleware(PreventRequestForgery::class);
        $user = User::factory()->create();

        $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('demo_reset_url');

        $url = session('demo_reset_url');
        $this->get($url)->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ResetPassword')
                ->where('email', $user->email));
    }

    public function test_valid_token_changes_password_once_and_invalid_or_expired_tokens_fail(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-secret')]);
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => 'wrong-token', 'email' => $user->email,
            'password' => 'new-secret', 'password_confirmation' => 'new-secret',
        ])->assertSessionHasErrors('email');

        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'new-secret', 'password_confirmation' => 'new-secret',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('new-secret', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'again-secret', 'password_confirmation' => 'again-secret',
        ])->assertSessionHasErrors('email');

        $expiredToken = Password::createToken($user);
        DB::table('password_reset_tokens')->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        $this->post('/reset-password', [
            'token' => $expiredToken, 'email' => $user->email,
            'password' => 'again-secret', 'password_confirmation' => 'again-secret',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('new-secret', $user->fresh()->password));
    }
}

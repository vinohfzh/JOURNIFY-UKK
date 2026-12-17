<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * PHASE 2 — password reset request and redemption.
 *
 * Covers the route mapping frame `Mbbu8` rows:
 *   GET/POST /forgot-password, GET /reset-password/{token}, POST /reset-password
 * and AUTH · 03 requirement 04 (hashed, expiring, single-use tokens).
 */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Lupa password?');
    }

    public function test_reset_link_is_sent_for_a_known_account(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'guru@sekolah.sch.id']);

        $this->post('/forgot-password', ['identifier' => 'guru@sekolah.sch.id'])
            ->assertSessionHas('status', 'reset-link-requested');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    /**
     * The response must not reveal whether an account exists. The design states
     * this twice ("Respons generik", "Respons selalu generik").
     */
    public function test_unknown_account_receives_the_same_generic_response(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['identifier' => 'tidak-ada@sekolah.sch.id'])
            ->assertSessionHas('status', 'reset-link-requested')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_reset_screen_renders_for_a_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'guru@sekolah.sch.id']);

        $this->post('/forgot-password', ['identifier' => 'guru@sekolah.sch.id']);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->get('/reset-password/'.$notification->token.'?email='.$user->email)
                ->assertOk()
                ->assertSee('Atur password baru');

            return true;
        });
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => Hash::make('password-lama'),
        ]);

        $this->post('/forgot-password', ['identifier' => 'guru@sekolah.sch.id']);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->post('/reset-password', [
                'token' => $notification->token,
                'identifier' => $user->email,
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ])->assertRedirect(route('login'));

            $this->assertTrue(Hash::check('password-baru-123', $user->fresh()->password));

            return true;
        });
    }

    public function test_password_is_never_stored_in_plaintext_after_reset(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'guru@sekolah.sch.id']);

        $this->post('/forgot-password', ['identifier' => 'guru@sekolah.sch.id']);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->post('/reset-password', [
                'token' => $notification->token,
                'identifier' => $user->email,
                'password' => 'rahasia-sekali-99',
                'password_confirmation' => 'rahasia-sekali-99',
            ]);

            // Requirement 02 — only a hash is persisted.
            $this->assertNotSame('rahasia-sekali-99', $user->fresh()->password);

            return true;
        });
    }

    public function test_password_cannot_be_reset_with_an_invalid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => Hash::make('password-lama'),
        ]);

        $this->post('/reset-password', [
            'token' => 'token-palsu',
            'identifier' => $user->email,
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertSessionHas('status', 'reset-failed');

        // The original password still works.
        $this->assertTrue(Hash::check('password-lama', $user->fresh()->password));
    }

    /**
     * A reset token is single use: redeeming it twice must fail.
     */
    public function test_reset_token_cannot_be_used_twice(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'guru@sekolah.sch.id']);

        $this->post('/forgot-password', ['identifier' => 'guru@sekolah.sch.id']);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $payload = [
                'token' => $notification->token,
                'identifier' => $user->email,
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ];

            $this->post('/reset-password', $payload)->assertRedirect(route('login'));

            // Second redemption of the same token is refused.
            $this->post('/reset-password', $payload)->assertSessionHas('status', 'reset-failed');

            return true;
        });
    }

    public function test_reset_requires_a_matching_confirmation(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'guru@sekolah.sch.id']);

        $this->post('/forgot-password', ['identifier' => 'guru@sekolah.sch.id']);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->post('/reset-password', [
                'token' => $notification->token,
                'identifier' => $user->email,
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-berbeda',
            ])->assertSessionHasErrors('password');

            return true;
        });
    }
}

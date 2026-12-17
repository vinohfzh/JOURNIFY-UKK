<?php

namespace Tests\Feature\Auth;

use App\Models\AccountActivationToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * PHASE 2 — account activation.
 *
 * Covers the route mapping frame `Mbbu8` rows:
 *   GET  /account/activate/{token}  "Validasi hash token, expiry, dan status unused"
 *   POST /account/activate          "Set password; konsumsi token secara atomik"
 * and AUTH · 03 requirement 04.
 */
class AccountActivationTest extends TestCase
{
    use RefreshDatabase;

    private function invitedUser(): array
    {
        $user = User::factory()->create([
            'email' => 'baru@sekolah.sch.id',
            'password' => Hash::make('placeholder'),
        ]);

        [$token, $raw] = AccountActivationToken::issueFor($user);

        return [$user, $token, $raw];
    }

    public function test_activation_screen_renders_for_a_valid_token(): void
    {
        [, , $raw] = $this->invitedUser();

        $this->get('/account/activate/'.$raw)
            ->assertOk()
            ->assertSee('Aktifkan akun JOURNIFY')
            ->assertSee('Undangan valid');
    }

    /**
     * "Jangan tampilkan form aktif. Arahkan ke pihak sekolah untuk undangan baru."
     */
    public function test_unknown_token_never_renders_the_form(): void
    {
        $this->get('/account/activate/token-tidak-dikenal')
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'invalid-invitation');
    }

    public function test_expired_token_is_rejected(): void
    {
        [, $token, $raw] = $this->invitedUser();

        // Push the expiry into the past.
        $token->forceFill(['expires_at' => Carbon::now()->subMinute()])->save();

        $this->get('/account/activate/'.$raw)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'invalid-invitation');
    }

    public function test_already_used_token_is_rejected(): void
    {
        [, $token, $raw] = $this->invitedUser();

        $token->forceFill(['used_at' => Carbon::now()])->save();

        $this->get('/account/activate/'.$raw)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'invalid-invitation');
    }

    public function test_activation_sets_the_password_and_consumes_the_token(): void
    {
        [$user, $token, $raw] = $this->invitedUser();

        $this->post('/account/activate', [
            'token' => $raw,
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('password-baru-123', $user->fresh()->password));

        // Requirement 04 — single use.
        $this->assertNotNull($token->fresh()->used_at);
    }

    /**
     * "konsumsi token secara atomik" — a redeemed token cannot be redeemed again.
     */
    public function test_token_cannot_be_redeemed_twice(): void
    {
        [, , $raw] = $this->invitedUser();

        $payload = [
            'token' => $raw,
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ];

        $this->post('/account/activate', $payload)->assertRedirect(route('login'));

        $this->post('/account/activate', $payload)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'invalid-invitation');
    }

    public function test_password_is_hashed_not_stored_in_plaintext(): void
    {
        [$user, , $raw] = $this->invitedUser();

        $this->post('/account/activate', [
            'token' => $raw,
            'password' => 'sangat-rahasia-77',
            'password_confirmation' => 'sangat-rahasia-77',
        ]);

        $this->assertNotSame('sangat-rahasia-77', $user->fresh()->password);
    }

    public function test_activation_requires_a_matching_confirmation(): void
    {
        [, , $raw] = $this->invitedUser();

        $this->post('/account/activate', [
            'token' => $raw,
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-berbeda',
        ])->assertSessionHasErrors('password');
    }

    /**
     * The token hash — not the raw token — is what lands in the database.
     */
    public function test_database_stores_a_hash_not_the_raw_token(): void
    {
        [, , $raw] = $this->invitedUser();

        $this->assertDatabaseMissing('account_activation_tokens', ['token_hash' => $raw]);
        $this->assertDatabaseHas('account_activation_tokens', [
            'token_hash' => AccountActivationToken::hash($raw),
        ]);
    }

    public function test_there_is_no_public_registration_route(): void
    {
        // Requirement 12 — activation is invite-only.
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
    }
}

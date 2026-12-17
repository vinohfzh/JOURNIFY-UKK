<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * PHASE 2 — change password for the signed-in account.
 *
 * Covers the route mapping frame `Mbbu8` rows:
 *   GET /account/password  "Pengaturan akun"
 *   PUT /account/password  "Re-auth dapat diwajibkan"
 */
class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/account/password')->assertRedirect(route('login'));
        $this->put('/account/password', [])->assertRedirect(route('login'));
    }

    public function test_screen_renders_for_an_authenticated_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/account/password')
            ->assertOk()
            ->assertSee('Ganti password')
            ->assertSee('Autentikasi ulang diperlukan');
    }

    public function test_password_can_be_changed_with_the_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password-lama')]);

        $this->actingAs($user)->put('/account/password', [
            'current_password' => 'password-lama',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertSessionHas('status', 'password-updated');

        $this->assertTrue(Hash::check('password-baru-123', $user->fresh()->password));
    }

    /**
     * The current-password field is the concrete form of "re-auth": without the
     * existing password the change is refused.
     */
    public function test_change_is_refused_without_the_correct_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password-lama')]);

        $this->actingAs($user)->put('/account/password', [
            'current_password' => 'password-salah',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password-lama', $user->fresh()->password));
    }

    public function test_change_requires_a_matching_confirmation(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password-lama')]);

        $this->actingAs($user)->put('/account/password', [
            'current_password' => 'password-lama',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-berbeda',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password-lama', $user->fresh()->password));
    }

    /**
     * State 8 — a mismatch is a confirmation-field error, so the string does
     * not also render on the new-password field (which would double it).
     *
     * The follow-up GET is issued without any intervening session assertion:
     * calling `$this->session()` between requests ages the flashed errors, and
     * a browser would instead follow the redirect as its own request.
     */
    public function test_mismatch_renders_once_on_the_confirmation_field(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password-lama')]);

        $this->actingAs($user)->from('/account/password')->put('/account/password', [
            'current_password' => 'password-lama',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-berbeda',
        ]);

        $html = (string) $this->actingAs($user)->get('/account/password')->getContent();

        $this->assertSame(
            1,
            substr_count($html, 'Password tidak cocok. Periksa kembali konfirmasi password.'),
            'The mismatch must render exactly once.'
        );
        $this->assertStringNotContainsString('id="password-error"', $html);
        $this->assertStringContainsString('id="password_confirmation-error"', $html);

        // The change was refused.
        $this->assertTrue(Hash::check('password-lama', $user->fresh()->password));
    }

    public function test_success_confirmation_uses_the_design_copy(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password-lama')]);

        $this->actingAs($user)->put('/account/password', [
            'current_password' => 'password-lama',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ]);

        $html = (string) $this->actingAs($user)->get('/account/password')->getContent();

        $this->assertStringContainsString('Password berhasil diubah', $html);
        $this->assertStringContainsString('Password baru tersimpan.', $html);
    }

    public function test_new_password_is_hashed(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password-lama')]);

        $this->actingAs($user)->put('/account/password', [
            'current_password' => 'password-lama',
            'password' => 'rahasia-baru-88',
            'password_confirmation' => 'rahasia-baru-88',
        ]);

        $this->assertNotSame('rahasia-baru-88', $user->fresh()->password);
    }

    public function test_session_id_rotates_after_a_password_change(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password-lama')]);

        $this->actingAs($user)->get('/account/password');
        $before = session()->getId();

        $this->actingAs($user)->put('/account/password', [
            'current_password' => 'password-lama',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ]);

        $this->assertNotSame($before, session()->getId());
    }

    public function test_role_cannot_be_escalated_through_the_password_form(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password-lama'),
            'role' => \App\Enums\Role::Guru,
        ]);

        $this->actingAs($user)->put('/account/password', [
            'current_password' => 'password-lama',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
            'role' => 'tu',
        ]);

        // role is not fillable through this path.
        $this->assertSame(\App\Enums\Role::Guru, $user->fresh()->role);
    }
}

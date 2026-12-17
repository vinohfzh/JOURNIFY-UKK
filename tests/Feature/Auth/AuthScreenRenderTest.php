<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\AccountActivationToken;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * PHASE 2 — every authentication screen renders from the real design.
 *
 * The ten frames in design/journify.pen are five screens x {desktop, mobile}.
 * Desktop and mobile are the same markup tree switched at the `lg` breakpoint,
 * so each screen is asserted once here. This test guards against the failure
 * mode recorded in PHASE 1, where a component rendered as a literal `<x-...`
 * string and silently "passed".
 */
class AuthScreenRenderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string, 2: bool}>
     */
    public static function screenProvider(): array
    {
        return [
            'login' => ['/login', 'Masuk ke JOURNIFY', false],
            'activate' => ['/account/activate/{token}', 'Aktifkan akun JOURNIFY', false],
            'forgot-password' => ['/forgot-password', 'Lupa password?', false],
            'reset-password' => ['/reset-password/{token}', 'Atur password baru', false],
            'change-password' => ['/account/password', 'Ganti password', true],
        ];
    }

    #[DataProvider('screenProvider')]
    public function test_screen_renders_without_unresolved_components(
        string $uri,
        string $expected,
        bool $authenticated,
    ): void {
        $url = $this->resolveUrl($uri);

        if ($authenticated) {
            $this->actingAs(User::factory()->create());
        }

        $response = $this->get($url);

        // A redirect here would mean the screen never rendered at all.
        $response->assertOk();
        $response->assertSee($expected);

        $html = (string) $response->getContent();

        // Guard the PHASE 1 failure mode: an unrendered component tag survives
        // into the output as a literal string.
        $this->assertStringNotContainsString('<x-', $html);
        $this->assertStringNotContainsString('&lt;x-', $html);
    }

    /**
     * Build a requestable URL, minting a real token where the route needs one.
     */
    private function resolveUrl(string $uri): string
    {
        if (str_starts_with($uri, '/account/activate')) {
            $user = User::factory()->create();
            [, $raw] = AccountActivationToken::issueFor($user);

            return str_replace('{token}', $raw, $uri);
        }

        // The reset screen renders for any token string; the broker validates
        // the token on POST, not on GET.
        return str_replace('{token}', 'token-uji', $uri);
    }

    /**
     * The brand panel copy is part of the design contract for every screen.
     */
    public function test_screens_show_the_invite_only_policy(): void
    {
        $this->get('/login')->assertSee('INVITE-ONLY', false);
        $this->get('/forgot-password')->assertSee('INVITE-ONLY', false);
    }

    public function test_login_screen_uses_the_nunito_font(): void
    {
        $this->get('/login')->assertSee('nunito', false);
    }

    /**
     * Requirement 12 — no public registration surface exists anywhere.
     */
    public function test_no_registration_screen_exists(): void
    {
        foreach (['/register', '/signup', '/daftar'] as $uri) {
            $this->get($uri)->assertNotFound();
        }
    }

    /**
     * Requirement 08 — role authorization is enforced server-side.
     */
    public function test_role_middleware_redirects_a_mismatched_role_to_403(): void
    {
        $this->registerRoleProbe();

        $guru = User::factory()->role(Role::Guru)->create();
        $tu = User::factory()->role(Role::Tu)->create();

        $this->actingAs($guru)->get('/_test/guru-only')->assertOk()->assertSee('guru-area');
        $this->actingAs($tu)->get('/_test/guru-only')->assertRedirect(route('errors.403'));
    }

    public function test_guest_hitting_a_role_route_is_sent_to_login(): void
    {
        $this->registerRoleProbe();

        $this->get('/_test/guru-only')->assertRedirect(route('login'));
    }

    /**
     * The 403 target itself renders for an authenticated user.
     */
    public function test_forbidden_page_renders(): void
    {
        $this->actingAs(User::factory()->role(Role::Guru)->create())
            ->get('/forbidden')
            ->assertOk()
            ->assertSee('403');
    }

    /**
     * Registered inline so this test does not depend on PHASE 3 routes.
     */
    private function registerRoleProbe(): void
    {
        Route::middleware(['web', 'auth', 'role:guru'])
            ->get('/_test/guru-only', fn () => 'guru-area');
    }

    /**
     * `xC9MX` — a rejected login shows the generic message once, in the alert,
     * and leaves both inputs in their default state. The message must not also
     * appear inline under the identifier (which would double it), and the
     * identifier must not be marked invalid.
     */
    public function test_rejected_login_shows_the_message_once_and_keeps_inputs_default(): void
    {
        User::factory()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => Hash::make('password-benar'),
        ]);

        $this->post('/login', [
            'identifier' => 'guru@sekolah.sch.id',
            'password' => 'password-salah',
        ]);

        $html = (string) $this->get('/login')->getContent();

        // The single generic message, rendered exactly once.
        $this->assertSame(
            1,
            substr_count($html, 'Identitas akun atau password tidak sesuai. Periksa kembali atau gunakan Lupa password.'),
            'The rejection message must render exactly once (alert only).'
        );

        // Alert surface is present with the design's title.
        $this->assertStringContainsString('Tidak dapat masuk', $html);

        // No inline field error, and the identifier input is not in danger state.
        $this->assertStringNotContainsString('id="identifier-error"', $html);
        $this->assertStringNotContainsString('border-danger', $html);
    }

    /**
     * Required-field validation is a field error, not an alert (`Form Field /
     * true / error`), so it stays inline under the control.
     */
    public function test_required_field_validation_renders_inline(): void
    {
        $this->post('/login', ['password' => 'apa-saja']);

        $html = (string) $this->get('/login')->getContent();

        $this->assertStringContainsString('id="identifier-error"', $html);
        $this->assertStringContainsString('Identitas akun wajib diisi.', $html);
        $this->assertStringNotContainsString('Tidak dapat masuk', $html);
    }

    /**
     * The design's reset card has no identifier field (eyebrow, title,
     * subtitle, info alert, two password fields, mismatch block, submit), so
     * the identifier travels hidden.
     */
    public function test_reset_screen_has_no_visible_identifier_field(): void
    {
        $html = (string) $this->get('/reset-password/token-uji?email=guru@sekolah.sch.id')->getContent();

        $this->assertStringContainsString('name="identifier"', $html);
        $this->assertStringNotContainsString('for="identifier"', $html);
        $this->assertStringNotContainsString('id="identifier"', $html);
    }

    /**
     * `iGpnc` — the mismatch appears once, as a block after the confirmation
     * field, with only the confirmation control marked invalid.
     */
    public function test_reset_mismatch_renders_once_after_the_confirmation_field(): void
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
            ]);

            $html = (string) $this->get('/reset-password/'.$notification->token.'?email='.$user->email)->getContent();

            $this->assertSame(
                1,
                substr_count($html, 'Password tidak cocok. Periksa kembali konfirmasi password.'),
                'The mismatch must render exactly once.'
            );

            // The baseline frame renders the mismatch as its own block after
            // the confirmation field (icon + text), not as a field helper, so
            // it is not attached to a control via a `-error` id.
            $this->assertStringNotContainsString('id="password-error"', $html);
            $this->assertStringNotContainsString('id="password_confirmation-error"', $html);

            // It is announced rather than silent.
            $this->assertStringContainsString('role="alert"', $html);

            return true;
        });
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * PHASE 2 — login and logout behaviour.
 *
 * Covers the route mapping frame `Mbbu8` rows:
 *   GET/POST /login, POST /logout
 * and AUTH · 03 requirements 01, 03, 06 and 07.
 */
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Throttling is exercised deliberately in its own test; clear the
        // limiter between tests so unrelated cases cannot trip it.
        RateLimiter::clear('login');
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk ke JOURNIFY');
    }

    public function test_users_can_authenticate_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => Hash::make('password-benar'),
        ]);

        $response = $this->post('/login', [
            'identifier' => 'guru@sekolah.sch.id',
            'password' => 'password-benar',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('guru.dashboard'));
    }

    public function test_login_regenerates_the_session_id(): void
    {
        User::factory()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => Hash::make('password-benar'),
        ]);

        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', [
            'identifier' => 'guru@sekolah.sch.id',
            'password' => 'password-benar',
        ]);

        // Requirement 06 — a new session ID immediately after login.
        $this->assertNotSame($before, session()->getId());
    }

    /**
     * A rejected request is an alert, not a field error: the design's `xC9MX`
     * state leaves both inputs in `variant {"state":"default"}` and shows the
     * message only in the "Invalid Credentials Alert".
     */
    public function test_users_cannot_authenticate_with_an_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => Hash::make('password-benar'),
        ]);

        $this->post('/login', [
            'identifier' => 'guru@sekolah.sch.id',
            'password' => 'password-salah',
        ])->assertSessionHasErrors('identifier', null, LoginRequest::ERROR_BAG);

        // The field itself is not marked invalid, so the message is not
        // duplicated inline under the identifier.
        $this->assertArrayNotHasKey(
            'identifier',
            session('errors')->getBag('default')->getMessages()
        );

        $this->assertGuest();
    }

    /**
     * The design requires one generic message so the form cannot be used to
     * discover which accounts exist (`d6vFmD` security note).
     */
    public function test_unknown_and_known_accounts_produce_the_same_message(): void
    {
        User::factory()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => Hash::make('password-benar'),
        ]);

        $known = $this->post('/login', [
            'identifier' => 'guru@sekolah.sch.id',
            'password' => 'password-salah',
        ])->assertSessionHasErrors('identifier', null, LoginRequest::ERROR_BAG);

        $unknown = $this->post('/login', [
            'identifier' => 'tidak-ada@sekolah.sch.id',
            'password' => 'password-salah',
        ])->assertSessionHasErrors('identifier', null, LoginRequest::ERROR_BAG);

        $this->assertSame(
            $known->getSession()->get('errors')->getBag(LoginRequest::ERROR_BAG)->first('identifier'),
            $unknown->getSession()->get('errors')->getBag(LoginRequest::ERROR_BAG)->first('identifier')
        );
    }

    /**
     * The alert copy is taken verbatim from the design state frame.
     */
    public function test_rejection_uses_the_designs_alert_copy(): void
    {
        User::factory()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => Hash::make('password-benar'),
        ]);

        $this->post('/login', [
            'identifier' => 'guru@sekolah.sch.id',
            'password' => 'password-salah',
        ])->assertSessionHasErrors([
            'identifier' => LoginRequest::GENERIC_FAILURE,
        ], null, LoginRequest::ERROR_BAG);
    }

    public function test_login_is_rate_limited_after_repeated_failures(): void
    {
        User::factory()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => Hash::make('password-benar'),
        ]);

        $max = (int) config('auth.login.max_attempts');

        for ($i = 0; $i < $max; $i++) {
            $this->post('/login', [
                'identifier' => 'guru@sekolah.sch.id',
                'password' => 'password-salah',
            ]);
        }

        // The next attempt is refused even with the correct password.
        $this->post('/login', [
            'identifier' => 'guru@sekolah.sch.id',
            'password' => 'password-benar',
        ])->assertSessionHasErrors('identifier', null, LoginRequest::ERROR_BAG);

        $this->assertGuest();
    }

    /**
     * The identifier format is an open TBD in the design, so only presence is
     * enforced — a non-email identifier is not rejected as malformed.
     */
    public function test_login_requires_an_identifier(): void
    {
        $this->post('/login', [
            'password' => 'apa-saja',
        ])->assertSessionHasErrors('identifier');
    }

    public function test_users_can_logout_and_the_session_is_invalidated(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    /**
     * Role comes from stored data and decides the landing page. The login form
     * carries no role field at all (requirement 08).
     */
    public function test_each_role_lands_on_its_own_dashboard(): void
    {
        foreach ([
            Role::Guru->value => 'guru.dashboard',
            Role::Kurikulum->value => 'kurikulum.dashboard',
            Role::Tu->value => 'tu.dashboard',
        ] as $role => $routeName) {
            $user = User::factory()->role(Role::from($role))->create([
                'email' => $role.'@sekolah.sch.id',
                'password' => Hash::make('password-benar'),
            ]);

            $this->post('/login', [
                'identifier' => $role.'@sekolah.sch.id',
                'password' => 'password-benar',
            ])->assertRedirect(route($routeName));

            $this->post('/logout');
        }
    }

    public function test_login_form_does_not_accept_a_role_field(): void
    {
        // A submitted role must not influence the session's authorization.
        $user = User::factory()->role(Role::Guru)->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => Hash::make('password-benar'),
            'role' => Role::Guru,
        ]);

        $this->post('/login', [
            'identifier' => 'guru@sekolah.sch.id',
            'password' => 'password-benar',
            'role' => 'tu',
        ])->assertRedirect(route('guru.dashboard'));

        $this->assertSame(Role::Guru, $user->fresh()->role);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The root URL redirects to the Guru dashboard, as defined in routes/web.php.
     */
    public function test_the_root_url_redirects_to_the_guru_dashboard(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/guru/dashboard');
    }

    /**
     * PHASE 1 routes still resolve and render without a Blade or CSS error.
     *
     * PHASE 3 note: `/guru/dashboard` is no longer a public shell — it is now
     * the entry point of the Guru module and sits behind `auth` + `role:guru`.
     * This test asserts the new contract explicitly instead of a blanket 200, so
     * the change is visible rather than silently accommodated.
     */
    public function test_foundation_routes_render_successfully(): void
    {
        // Still-open placeholder shells owned by PHASES 4-5.
        foreach ([
            '/kurikulum/dashboard',
            '/tu/dashboard',
            '/design-system',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }

        // The Guru dashboard requires a session and the Guru role.
        $this->get('/guru/dashboard')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->role(Role::Guru)->create())
            ->get('/guru/dashboard')
            ->assertOk();
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The root URL redirects to the Guru dashboard, as defined in routes/web.php.
     */
    public function test_the_root_url_redirects_to_the_guru_dashboard(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/guru/dashboard');
    }

    /**
     * Every PHASE 1 route resolves and renders without a Blade or CSS error.
     */
    public function test_foundation_routes_render_successfully(): void
    {
        foreach ([
            '/guru/dashboard',
            '/kurikulum/dashboard',
            '/tu/dashboard',
            '/design-system',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }
    }
}

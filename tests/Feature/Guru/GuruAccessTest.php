<?php

namespace Tests\Feature\Guru;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PHASE 3 — authentication and role protection for the Guru module.
 *
 * Every Guru route must require a session and the Guru role (brief §5). The
 * tests also pin that the PHASE 1/2 entry points still behave, so this phase
 * cannot have broken authentication.
 */
class GuruAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function guruRouteProvider(): array
    {
        return [
            'dashboard' => ['get', '/guru/dashboard'],
            'journals index' => ['get', '/guru/journals'],
            'journals create' => ['get', '/guru/journals/create'],
            'journal store' => ['post', '/guru/journals'],
        ];
    }

    /**
     * @dataProvider guruRouteProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('guruRouteProvider')]
    public function test_guests_are_redirected_to_login(string $method, string $uri): void
    {
        $this->{$method}($uri)->assertRedirect(route('login'));
    }

    /**
     * @dataProvider guruRouteProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('guruRouteProvider')]
    public function test_non_guru_roles_are_refused(string $method, string $uri): void
    {
        foreach ([Role::Kurikulum, Role::Tu] as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)
                ->{$method}($uri)
                ->assertRedirect(route('errors.403'));
        }
    }

    public function test_guru_can_open_the_dashboard(): void
    {
        $this->actingAs(User::factory()->role(Role::Guru)->create())
            ->get('/guru/dashboard')
            ->assertOk()
            ->assertSee('Dasbor Guru');
    }

    public function test_guru_can_open_the_journal_history(): void
    {
        $this->actingAs(User::factory()->role(Role::Guru)->create())
            ->get('/guru/journals')
            ->assertOk()
            ->assertSee('Riwayat Jurnal');
    }

    public function test_guru_can_open_the_create_form(): void
    {
        $this->actingAs(User::factory()->role(Role::Guru)->create())
            ->get('/guru/journals/create')
            ->assertOk()
            ->assertSee('Buat Jurnal Mengajar');
    }

    /**
     * The signed-in teacher's own name is what the shell renders — never the
     * PHASE 1 placeholder.
     */
    public function test_shell_shows_the_authenticated_user(): void
    {
        $user = User::factory()->role(Role::Guru)->create(['name' => 'Sari Kusuma']);

        $this->actingAs($user)
            ->get('/guru/dashboard')
            ->assertOk()
            ->assertSee('Sari Kusuma')
            ->assertDontSee('Rina Wulandari');
    }
}
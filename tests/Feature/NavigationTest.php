<?php

namespace Tests\Feature;

use App\Models\User;
use App\View\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * #25: shared layout and navigation by role (RNF04).
 */
class NavigationTest extends TestCase
{
    use RefreshDatabase;

    private const EVERYONE = ['dashboard', 'catalogo.index', 'reservas.index', 'historico.index'];

    private const GESTAO = ['gestao.painel', 'gestao.reservas.index', 'gestao.emprestimos.index', 'gestao.manutencoes.index'];

    private const ADMIN = ['admin.categorias.index', 'admin.equipamentos.index', 'admin.utilizadores.index'];

    /**
     * @return array<string, array{string}>
     */
    public static function roles(): array
    {
        return [
            'utilizador' => ['utilizador'],
            'gestor' => ['gestor'],
            'administrador' => ['administrador'],
        ];
    }

    private function userWithRole(string $role): User
    {
        return match ($role) {
            'gestor' => User::factory()->gestor()->create(),
            'administrador' => User::factory()->administrador()->create(),
            default => User::factory()->create(),
        };
    }

    #[DataProvider('roles')]
    public function test_every_link_in_the_menu_opens_for_that_role(string $role): void
    {
        $user = $this->userWithRole($role);

        foreach (Navigation::for($user) as $section) {
            foreach ($section['items'] as $item) {
                $this->actingAs($user)
                    ->get(route($item['route']))
                    ->assertOk();
            }
        }
    }

    public function test_utilizador_menu_has_no_gestao_or_admin_section(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $response->assertOk()
            ->assertSee('Catálogo')
            ->assertSee('Minhas reservas')
            ->assertDontSee('Gestão')
            ->assertDontSee('Administração')
            ->assertDontSee(route('gestao.painel'))
            ->assertDontSee(route('admin.categorias.index'));
    }

    public function test_gestor_menu_has_gestao_but_not_admin(): void
    {
        $response = $this->actingAs(User::factory()->gestor()->create())->get('/dashboard');

        $response->assertOk()
            ->assertSee('Gestão')
            ->assertSee(route('gestao.reservas.index'))
            ->assertDontSee('Administração')
            ->assertDontSee(route('admin.utilizadores.index'));
    }

    public function test_administrador_menu_has_gestao_and_admin(): void
    {
        $response = $this->actingAs(User::factory()->administrador()->create())->get('/dashboard');

        $response->assertOk()
            ->assertSee('Gestão')
            ->assertSee('Administração')
            ->assertSee(route('gestao.manutencoes.index'))
            ->assertSee(route('admin.equipamentos.index'));
    }

    public function test_utilizador_cannot_open_gestao_or_admin_pages(): void
    {
        $user = User::factory()->create();

        foreach ([...self::GESTAO, ...self::ADMIN] as $route) {
            $this->actingAs($user)->get(route($route))
                ->assertForbidden()
                ->assertSee('Sem acesso');
        }
    }

    public function test_gestor_opens_gestao_pages_but_not_admin_pages(): void
    {
        $gestor = User::factory()->gestor()->create();

        foreach (self::GESTAO as $route) {
            $this->actingAs($gestor)->get(route($route))->assertOk();
        }

        foreach (self::ADMIN as $route) {
            $this->actingAs($gestor)->get(route($route))->assertForbidden();
        }
    }

    public function test_guest_is_sent_to_login(): void
    {
        foreach ([...self::EVERYONE, ...self::GESTAO, ...self::ADMIN] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_current_page_is_marked_in_both_menus(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('catalogo.index'));

        // Desktop bar + mobile menu, and nothing else.
        $this->assertSame(2, substr_count($response->getContent(), 'aria-current="page"'));
    }

    public function test_page_title_names_the_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('catalogo.index'))
            ->assertSee('<title>Catálogo · '.config('app.name').'</title>', false);
    }

    public function test_layout_shows_flash_messages(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['success' => 'Reserva criada.', 'error' => 'Equipamento indisponível.'])
            ->get('/dashboard')
            ->assertSee('Reserva criada.')
            ->assertSee('Equipamento indisponível.')
            ->assertSee('role="alert"', false);
    }

    public function test_menu_shows_username_and_role(): void
    {
        $gestor = User::factory()->gestor()->create(['username' => 'ana_gestora']);

        $this->actingAs($gestor)
            ->get('/dashboard')
            ->assertSee('ana_gestora')
            ->assertSee('Gestor');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_gates_allow_only_the_expected_roles(): void
    {
        $utilizador = User::factory()->create();
        $gestor = User::factory()->gestor()->create();
        $admin = User::factory()->administrador()->create();

        $this->assertTrue($utilizador->can('reservar'));
        $this->assertFalse($gestor->can('reservar'));
        $this->assertFalse($admin->can('reservar'));

        $this->assertFalse($utilizador->can('gerir'));
        $this->assertTrue($gestor->can('gerir'));
        $this->assertTrue($admin->can('gerir'));

        $this->assertFalse($utilizador->can('administrar'));
        $this->assertFalse($gestor->can('administrar'));
        $this->assertTrue($admin->can('administrar'));
    }

    public function test_aceder_reserva_allows_owner_gestor_and_admin(): void
    {
        $dono = User::factory()->create();
        $reserva = Reserva::factory()->for($dono, 'user')->create();

        $this->assertTrue($dono->can('aceder-reserva', $reserva));
        $this->assertTrue(User::factory()->gestor()->create()->can('aceder-reserva', $reserva));
        $this->assertTrue(User::factory()->administrador()->create()->can('aceder-reserva', $reserva));
        $this->assertFalse(User::factory()->create()->can('aceder-reserva', $reserva));
    }

    public function test_api_route_refuses_wrong_role_with_the_portuguese_message(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());

        $this->postJson('/api/categorias', ['category_name' => 'Luzes'])
            ->assertForbidden()
            ->assertJson(['message' => 'Não tem permissão para aceder a este recurso.']);
    }

    public function test_web_route_refuses_wrong_role(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/categorias')->assertForbidden();

        $this->actingAs(User::factory()->administrador()->create())->get('/admin/categorias')->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}

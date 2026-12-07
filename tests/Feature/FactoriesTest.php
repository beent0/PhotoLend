<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Devolucao;
use App\Models\Emprestimo;
use App\Models\Manutencao;
use App\Models\Reserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_reserva_factory_creates_a_pending_reserva_ending_after_it_starts(): void
    {
        $reserva = Reserva::factory()->create();

        $this->assertDatabaseHas('users', ['user_id' => $reserva->user_id]);
        $this->assertSame('pendente', $reserva->fresh()->state);
        $this->assertTrue($reserva->end_date->gte($reserva->start_date));
        $this->assertSame('aprovada', Reserva::factory()->aprovada()->create()->state);
    }

    public function test_emprestimo_factory_uses_an_approved_reserva_and_a_gestor(): void
    {
        $emprestimo = Emprestimo::factory()->create();

        $this->assertDatabaseHas('reservas', ['reservation_id' => $emprestimo->reservation_id, 'state' => 'aprovada']);
        $this->assertDatabaseHas('users', ['user_id' => $emprestimo->manager_id, 'role' => Role::Gestor->value]);
    }

    public function test_devolucao_factory_points_at_an_existing_emprestimo(): void
    {
        $devolucao = Devolucao::factory()->create();

        $this->assertDatabaseHas('emprestimos', ['loan_id' => $devolucao->loan_id]);
        $this->assertSame('bom', $devolucao->final_state);
    }

    public function test_manutencao_factory_points_at_an_existing_equipamento(): void
    {
        $manutencao = Manutencao::factory()->create();

        $this->assertDatabaseHas('equipamentos', ['equipment_id' => $manutencao->equipment_id]);
        $this->assertTrue($manutencao->end_date->gte($manutencao->start_date));
    }
}

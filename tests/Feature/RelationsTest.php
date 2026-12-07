<?php

namespace Tests\Feature;

use App\Models\Devolucao;
use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Manutencao;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelationsTest extends TestCase
{
    use RefreshDatabase;

    private function makeReserva(?User $user = null): Reserva
    {
        return Reserva::create([
            'user_id' => ($user ?? User::factory()->create())->user_id,
            'start_date' => '2026-12-10 09:00:00',
            'end_date' => '2026-12-12 18:00:00',
        ]);
    }

    private function makeEmprestimo(?User $manager = null): Emprestimo
    {
        return Emprestimo::create([
            'reservation_id' => $this->makeReserva()->reservation_id,
            'manager_id' => ($manager ?? User::factory()->gestor()->create())->user_id,
            'picked_up_at' => '2026-12-10 09:30:00',
        ]);
    }

    public function test_user_has_many_reservas_and_reserva_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $reserva = $this->makeReserva($user);

        $this->assertTrue($user->reservas->first()->is($reserva));
        $this->assertTrue($reserva->user->is($user));
    }

    public function test_reserva_equipamentos_many_to_many_with_pivot_timestamps(): void
    {
        $reserva = $this->makeReserva();
        $equipamento = Equipamento::factory()->create();

        $reserva->equipamentos()->attach($equipamento->equipment_id);

        $this->assertTrue($reserva->equipamentos->first()->is($equipamento));
        $this->assertTrue($equipamento->reservas->first()->is($reserva));
        $this->assertNotNull($reserva->equipamentos->first()->pivot->created_at);
        $this->assertNotNull($reserva->equipamentos->first()->pivot->updated_at);
    }

    public function test_reserva_emprestimo_and_emprestimo_manager(): void
    {
        $manager = User::factory()->gestor()->create();
        $emprestimo = $this->makeEmprestimo($manager);

        $this->assertTrue($emprestimo->reserva->emprestimo->is($emprestimo));
        $this->assertTrue($emprestimo->manager->is($manager));
        $this->assertTrue($manager->emprestimosRegistados->first()->is($emprestimo));
    }

    public function test_emprestimo_devolucao_and_devolucao_emprestimo(): void
    {
        $emprestimo = $this->makeEmprestimo();
        $devolucao = Devolucao::create([
            'loan_id' => $emprestimo->loan_id,
            'returned_at' => '2026-12-12 17:00:00',
            'final_state' => 'bom',
        ]);

        $this->assertTrue($emprestimo->devolucao->is($devolucao));
        $this->assertTrue($devolucao->emprestimo->is($emprestimo));
    }

    public function test_equipamento_manutencoes_and_manutencao_equipamento(): void
    {
        $equipamento = Equipamento::factory()->create();
        $manutencao = Manutencao::create([
            'equipment_id' => $equipamento->equipment_id,
            'start_date' => '2026-12-14 10:00:00',
            'motive' => 'Sensor cleaning',
        ]);

        $this->assertTrue($equipamento->manutencoes->first()->is($manutencao));
        $this->assertTrue($manutencao->equipamento->is($equipamento));
    }
}

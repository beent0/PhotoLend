<?php

namespace Tests\Feature;

use App\Models\Devolucao;
use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Manutencao;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    use RefreshDatabase;

    private function makeReserva(): Reserva
    {
        return Reserva::create([
            'user_id' => User::factory()->create()->user_id,
            'start_date' => '2026-12-10 09:00:00',
            'end_date' => '2026-12-12 18:00:00',
        ]);
    }

    private function makeEmprestimo(): Emprestimo
    {
        return Emprestimo::create([
            'reservation_id' => $this->makeReserva()->reservation_id,
            'manager_id' => User::factory()->gestor()->create()->user_id,
            'picked_up_at' => '2026-12-10 09:30:00',
        ]);
    }

    public function test_reserva_is_saved_and_found_by_reservation_id(): void
    {
        $reserva = $this->makeReserva();

        $found = Reserva::find($reserva->reservation_id);

        $this->assertSame('reservas', $found->getTable());
        $this->assertInstanceOf(Carbon::class, $found->start_date);
        $this->assertInstanceOf(Carbon::class, $found->end_date);
        $this->assertSame('2026-12-12 18:00:00', $found->end_date->format('Y-m-d H:i:s'));
    }

    public function test_reserva_state_defaults_to_pendente(): void
    {
        $this->assertSame('pendente', $this->makeReserva()->fresh()->state);
    }

    public function test_emprestimo_is_saved_and_found_by_loan_id(): void
    {
        $emprestimo = $this->makeEmprestimo();

        $found = Emprestimo::find($emprestimo->loan_id);

        $this->assertSame('emprestimos', $found->getTable());
        $this->assertInstanceOf(Carbon::class, $found->picked_up_at);
        $this->assertSame('2026-12-10 09:30:00', $found->picked_up_at->format('Y-m-d H:i:s'));
    }

    public function test_devolucao_is_saved_and_found_by_return_id(): void
    {
        $devolucao = Devolucao::create([
            'loan_id' => $this->makeEmprestimo()->loan_id,
            'returned_at' => '2026-12-12 17:00:00',
            'final_state' => 'bom',
        ]);

        $found = Devolucao::find($devolucao->return_id);

        $this->assertSame('devolucoes', $found->getTable());
        $this->assertSame('bom', $found->final_state);
        $this->assertNull($found->observations);
        $this->assertInstanceOf(Carbon::class, $found->returned_at);
    }

    public function test_manutencao_is_saved_and_found_by_maintenance_id(): void
    {
        $manutencao = Manutencao::create([
            'equipment_id' => Equipamento::factory()->create()->equipment_id,
            'start_date' => '2026-12-14 10:00:00',
            'motive' => 'Sensor cleaning',
        ]);

        $found = Manutencao::find($manutencao->maintenance_id);

        $this->assertSame('manutencoes', $found->getTable());
        $this->assertSame('Sensor cleaning', $found->motive);
        $this->assertInstanceOf(Carbon::class, $found->start_date);
    }

    public function test_manutencao_end_date_may_be_null(): void
    {
        $manutencao = Manutencao::create([
            'equipment_id' => Equipamento::factory()->create()->equipment_id,
            'start_date' => '2026-12-14 10:00:00',
            'motive' => 'Lens repair',
        ]);

        $this->assertNull($manutencao->fresh()->end_date);
    }
}

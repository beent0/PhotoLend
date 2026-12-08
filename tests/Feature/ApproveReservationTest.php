<?php

namespace Tests\Feature;

use App\Models\Equipamento;
use App\Models\Manutencao;
use App\Models\Reserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ApproveReservationTest extends TestCase
{
    use RefreshDatabase;

    private function reserva(Equipamento $equipamento, string $state = 'pendente'): Reserva
    {
        $reserva = Reserva::factory()->create(['state' => $state, 'start_date' => now()->addDay(), 'end_date' => now()->addDays(3)]);
        $reserva->equipamentos()->attach($equipamento->equipment_id);

        return $reserva;
    }

    private function assertRejected(string $key, callable $call): void
    {
        try {
            $call();
            $this->fail('ValidationException esperada.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());
        }
    }

    public function test_approves_pending_reservation(): void
    {
        $reserva = $this->reserva(Equipamento::factory()->create());

        $reserva->approve();

        $this->assertSame('aprovada', $reserva->fresh()->state);
    }

    public function test_refuses_pending_reservation(): void
    {
        $reserva = $this->reserva(Equipamento::factory()->create());

        $reserva->refuse();

        $this->assertSame('recusada', $reserva->fresh()->state);
    }

    public function test_only_pending_can_be_approved_or_refused(): void
    {
        $equipamento = Equipamento::factory()->create();

        foreach (['aprovada', 'recusada', 'cancelada'] as $state) {
            $reserva = $this->reserva($equipamento, $state);
            $this->assertRejected('state', fn () => $reserva->approve());
            $this->assertRejected('state', fn () => $reserva->refuse());
            $this->assertSame($state, $reserva->fresh()->state);
        }
    }

    public function test_second_pending_for_same_period_fails_after_first_is_approved(): void
    {
        $equipamento = Equipamento::factory()->create();
        $primeira = $this->reserva($equipamento);
        $segunda = $this->reserva($equipamento);

        $primeira->approve();

        $this->assertRejected('equipamentos', fn () => $segunda->approve());
        $this->assertSame('pendente', $segunda->fresh()->state);
    }

    public function test_approve_fails_if_equipment_entered_maintenance(): void
    {
        $equipamento = Equipamento::factory()->create();
        $reserva = $this->reserva($equipamento);
        Manutencao::factory()->create(['equipment_id' => $equipamento->equipment_id, 'start_date' => now(), 'end_date' => null]);

        $this->assertRejected('equipamentos', fn () => $reserva->approve());
        $this->assertSame('pendente', $reserva->fresh()->state);
    }

    public function test_one_unavailable_equipment_blocks_the_whole_approval(): void
    {
        $livre = Equipamento::factory()->create();
        $ocupado = Equipamento::factory()->create();
        $this->reserva($ocupado, 'aprovada');
        $reserva = $this->reserva($livre);
        $reserva->equipamentos()->attach($ocupado->equipment_id);

        $this->assertRejected('equipamentos', fn () => $reserva->approve());
        $this->assertSame('pendente', $reserva->fresh()->state);
    }
}

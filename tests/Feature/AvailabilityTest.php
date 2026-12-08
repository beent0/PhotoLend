<?php

namespace Tests\Feature;

use App\Models\Devolucao;
use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Manutencao;
use App\Models\Reserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private function reservar(Equipamento $equipamento, string $state, $start, $end): Reserva
    {
        $reserva = Reserva::factory()->create(['state' => $state, 'start_date' => $start, 'end_date' => $end]);
        $reserva->equipamentos()->attach($equipamento->equipment_id);

        return $reserva;
    }

    public function test_free_equipment_is_available(): void
    {
        $equipamento = Equipamento::factory()->create();

        $this->assertTrue($equipamento->isAvailable(now()->addDay(), now()->addDays(3)));
    }

    public function test_approved_overlap_blocks(): void
    {
        $equipamento = Equipamento::factory()->create();
        $this->reservar($equipamento, 'aprovada', now()->addDays(2), now()->addDays(4));

        $this->assertFalse($equipamento->isAvailable(now()->addDays(3), now()->addDays(5)));
        $this->assertFalse($equipamento->isAvailable(now()->addDay(), now()->addDays(3)));
        $this->assertTrue($equipamento->isAvailable(now()->addDays(5), now()->addDays(6)));
    }

    public function test_non_approved_reservations_do_not_block(): void
    {
        $equipamento = Equipamento::factory()->create();
        foreach (['pendente', 'recusada', 'cancelada'] as $state) {
            $this->reservar($equipamento, $state, now()->addDays(2), now()->addDays(4));
        }

        $this->assertTrue($equipamento->isAvailable(now()->addDays(2), now()->addDays(4)));
    }

    public function test_touching_periods_do_not_overlap(): void
    {
        // the periods touch at the exact second, so every now() must return the same time
        $this->freezeSecond();

        $equipamento = Equipamento::factory()->create();
        $this->reservar($equipamento, 'aprovada', now()->addDays(2), now()->addDays(4));

        $this->assertTrue($equipamento->isAvailable(now()->addDays(4), now()->addDays(6)));
        $this->assertTrue($equipamento->isAvailable(now()->addDay(), now()->addDays(2)));
    }

    public function test_returned_loan_frees_equipment(): void
    {
        $equipamento = Equipamento::factory()->create();
        $reserva = $this->reservar($equipamento, 'aprovada', now()->addDays(2), now()->addDays(4));
        $emprestimo = Emprestimo::factory()->create(['reservation_id' => $reserva->reservation_id]);
        Devolucao::factory()->create(['loan_id' => $emprestimo->loan_id]);

        $this->assertTrue($equipamento->isAvailable(now()->addDays(2), now()->addDays(4)));
    }

    public function test_overdue_unreturned_loan_blocks_future_period(): void
    {
        $equipamento = Equipamento::factory()->create();
        $reserva = $this->reservar($equipamento, 'aprovada', now()->subDays(5), now()->subDay());
        Emprestimo::factory()->create(['reservation_id' => $reserva->reservation_id]);

        $this->assertFalse($equipamento->isAvailable(now()->addDays(2), now()->addDays(4)));
    }

    public function test_maintenance_overlap_blocks(): void
    {
        $equipamento = Equipamento::factory()->create();
        Manutencao::factory()->create([
            'equipment_id' => $equipamento->equipment_id,
            'start_date' => now()->addDays(2),
            'end_date' => now()->addDays(4),
        ]);

        $this->assertFalse($equipamento->isAvailable(now()->addDays(3), now()->addDays(5)));
    }

    public function test_open_ended_maintenance_blocks_forever(): void
    {
        $equipamento = Equipamento::factory()->create();
        Manutencao::factory()->create([
            'equipment_id' => $equipamento->equipment_id,
            'start_date' => now()->subDay(),
            'end_date' => null,
        ]);

        $this->assertFalse($equipamento->isAvailable(now()->addYears(5), now()->addYears(5)->addDay()));
    }

    public function test_finished_maintenance_outside_period_does_not_block(): void
    {
        $equipamento = Equipamento::factory()->create();
        Manutencao::factory()->create([
            'equipment_id' => $equipamento->equipment_id,
            'start_date' => now()->subDays(5),
            'end_date' => now()->subDays(2),
        ]);

        $this->assertTrue($equipamento->isAvailable(now()->addDay(), now()->addDays(3)));
    }

    public function test_inactive_equipment_is_never_available(): void
    {
        $equipamento = Equipamento::factory()->create(['state' => 'inativo']);

        $this->assertFalse($equipamento->isAvailable(now()->addDay(), now()->addDays(3)));
    }
}

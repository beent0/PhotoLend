<?php

namespace Tests\Feature;

use App\Models\Equipamento;
use App\Models\Manutencao;
use App\Models\Reserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private function assertRejected(string $key, callable $call): void
    {
        try {
            $call();
            $this->fail('ValidationException esperada.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());
        }
    }

    public function test_maintenance_starting_now_sets_state_and_blocks_availability(): void
    {
        $equipamento = Equipamento::factory()->create();

        $manutencao = $equipamento->startMaintenance('Limpeza do sensor.', now()->subHour(), now()->addDays(3));

        $this->assertSame('Limpeza do sensor.', $manutencao->motive);
        $this->assertSame('manutencao', $equipamento->fresh()->state);
        $this->assertFalse($equipamento->isAvailable(now()->addDay(), now()->addDays(2)));
    }

    public function test_future_maintenance_keeps_state_but_blocks_its_period(): void
    {
        $equipamento = Equipamento::factory()->create();

        $equipamento->startMaintenance('Revisão.', now()->addDays(5), now()->addDays(7));

        $this->assertSame('disponivel', $equipamento->fresh()->state);
        $this->assertFalse($equipamento->isAvailable(now()->addDays(6), now()->addDays(8)));
        $this->assertTrue($equipamento->isAvailable(now()->addDay(), now()->addDays(2)));
    }

    public function test_end_before_start_is_rejected(): void
    {
        $equipamento = Equipamento::factory()->create();

        $this->assertRejected('end_date', fn () => $equipamento->startMaintenance('Teste.', now()->addDays(2), now()->addDay()));
        $this->assertDatabaseCount('manutencoes', 0);
    }

    public function test_end_equal_to_start_is_rejected(): void
    {
        $equipamento = Equipamento::factory()->create();
        $dia = now()->addDay();

        $this->assertRejected('end_date', fn () => $equipamento->startMaintenance('Teste.', $dia, $dia));
        $this->assertDatabaseCount('manutencoes', 0);
    }

    public function test_approved_reservation_in_period_is_rejected(): void
    {
        $equipamento = Equipamento::factory()->create();
        $reserva = Reserva::factory()->aprovada()->create([
            'start_date' => now()->addDays(2),
            'end_date' => now()->addDays(4),
        ]);
        $reserva->equipamentos()->attach($equipamento->equipment_id);

        $this->assertRejected('start_date', fn () => $equipamento->startMaintenance('Teste.', now()->addDay(), now()->addDays(3)));
        // sem fim: apanha a reserva futura
        $this->assertRejected('start_date', fn () => $equipamento->startMaintenance('Teste.', now()));
        $this->assertDatabaseCount('manutencoes', 0);
    }

    public function test_finish_frees_equipment_for_later_period(): void
    {
        $equipamento = Equipamento::factory()->create();
        $manutencao = $equipamento->startMaintenance('Reparação.', now()->subDay());
        $this->assertFalse($equipamento->isAvailable(now()->addDay(), now()->addDays(2)));

        $manutencao->finish();

        $this->assertNotNull($manutencao->fresh()->end_date);
        $this->assertSame('disponivel', $equipamento->fresh()->state);
        $this->assertTrue($equipamento->isAvailable(now()->addDay(), now()->addDays(2)));
    }

    public function test_scheduled_maintenance_can_finish_early(): void
    {
        $equipamento = Equipamento::factory()->create(['state' => 'manutencao']);
        $manutencao = Manutencao::factory()->create([
            'equipment_id' => $equipamento->equipment_id,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(5),
        ]);

        $manutencao->finish();

        $this->assertTrue($manutencao->fresh()->end_date->lte(now()));
        $this->assertSame('disponivel', $equipamento->fresh()->state);
    }

    public function test_finished_maintenance_cannot_be_finished_again(): void
    {
        $manutencao = Manutencao::factory()->create([
            'start_date' => now()->subDays(3),
            'end_date' => now()->subDay(),
        ]);

        $this->assertRejected('end_date', fn () => $manutencao->finish());
    }

    public function test_maintenance_not_started_yet_cannot_be_finished(): void
    {
        $manutencao = Manutencao::factory()->create([
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(3),
        ]);

        $this->assertRejected('start_date', fn () => $manutencao->finish());
    }

    public function test_finish_keeps_state_when_another_maintenance_is_open(): void
    {
        $equipamento = Equipamento::factory()->create(['state' => 'manutencao']);
        $primeira = Manutencao::factory()->create(['equipment_id' => $equipamento->equipment_id, 'start_date' => now()->subDays(2), 'end_date' => null]);
        Manutencao::factory()->create(['equipment_id' => $equipamento->equipment_id, 'start_date' => now()->subDay(), 'end_date' => null]);

        $primeira->finish();

        $this->assertSame('manutencao', $equipamento->fresh()->state);
    }

    public function test_finish_does_not_overwrite_other_states(): void
    {
        $equipamento = Equipamento::factory()->create(['state' => 'inativo']);
        $manutencao = Manutencao::factory()->create(['equipment_id' => $equipamento->equipment_id, 'start_date' => now()->subDay(), 'end_date' => null]);

        $manutencao->finish();

        $this->assertSame('inativo', $equipamento->fresh()->state);
    }
}

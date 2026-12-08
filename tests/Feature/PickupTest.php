<?php

namespace Tests\Feature;

use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PickupTest extends TestCase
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

    public function test_pickup_creates_loan_and_marks_equipment_lent(): void
    {
        $gestor = User::factory()->gestor()->create();
        $reserva = Reserva::factory()->aprovada()->create();
        $equipamentos = Equipamento::factory()->count(2)->create(['state' => 'disponivel']);
        $reserva->equipamentos()->attach($equipamentos->modelKeys());

        $emprestimo = $reserva->pickUp($gestor);

        $this->assertSame($gestor->user_id, $emprestimo->manager_id);
        $this->assertSame($reserva->reservation_id, $emprestimo->reservation_id);
        $this->assertNotNull($emprestimo->picked_up_at);
        $this->assertSame('aprovada', $reserva->fresh()->state);
        foreach ($equipamentos as $equipamento) {
            $this->assertSame('emprestado', $equipamento->fresh()->state);
        }
    }

    public function test_only_approved_reservation_can_be_picked_up(): void
    {
        $gestor = User::factory()->gestor()->create();

        foreach (['pendente', 'recusada', 'cancelada'] as $state) {
            $reserva = Reserva::factory()->create(['state' => $state]);

            $this->assertRejected('state', fn () => $reserva->pickUp($gestor));
            $this->assertDatabaseCount('emprestimos', 0);
        }
    }

    public function test_reservation_cannot_be_picked_up_twice(): void
    {
        $gestor = User::factory()->gestor()->create();
        $reserva = Reserva::factory()->aprovada()->create();
        Emprestimo::factory()->create(['reservation_id' => $reserva->reservation_id]);

        $this->assertRejected('state', fn () => $reserva->pickUp($gestor));
        $this->assertDatabaseCount('emprestimos', 1);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Emprestimo;
use App\Models\Reserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CancelReservationTest extends TestCase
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

    public function test_cancels_pending_or_approved_reservation(): void
    {
        foreach (['pendente', 'aprovada'] as $state) {
            $reserva = Reserva::factory()->create(['state' => $state]);

            $reserva->cancel();

            $this->assertSame('cancelada', $reserva->fresh()->state);
        }
    }

    public function test_refused_or_cancelled_cannot_be_cancelled(): void
    {
        foreach (['recusada', 'cancelada'] as $state) {
            $reserva = Reserva::factory()->create(['state' => $state]);

            $this->assertRejected('state', fn () => $reserva->cancel());
            $this->assertSame($state, $reserva->fresh()->state);
        }
    }

    public function test_picked_up_reservation_cannot_be_cancelled(): void
    {
        $reserva = Reserva::factory()->aprovada()->create();
        Emprestimo::factory()->create(['reservation_id' => $reserva->reservation_id]);

        $this->assertRejected('state', fn () => $reserva->cancel());
        $this->assertSame('aprovada', $reserva->fresh()->state);
    }
}

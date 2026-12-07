<?php

namespace Tests\Feature;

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
}

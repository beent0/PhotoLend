<?php

namespace Tests\Feature;

use App\Models\Equipamento;
use App\Models\Manutencao;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateReservationTest extends TestCase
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
        $this->assertSame(0, Reserva::count());
    }

    public function test_books_pending_reservation_with_equipment(): void
    {
        $user = User::factory()->create();
        $equipamentos = Equipamento::factory()->count(2)->create();

        $reserva = Reserva::book($user, $equipamentos->modelKeys(), now()->addDay(), now()->addDays(3), 'Casamento');

        $this->assertSame('pendente', $reserva->state);
        $this->assertSame($user->user_id, $reserva->user_id);
        $this->assertSame('Casamento', $reserva->observations);
        $this->assertCount(2, $reserva->equipamentos);
    }

    public function test_same_day_period_is_allowed(): void
    {
        $equipamento = Equipamento::factory()->create();
        $dia = now()->addDay();

        $reserva = Reserva::book(User::factory()->create(), [$equipamento->equipment_id], $dia, $dia->copy()->addHours(2));

        $this->assertSame('pendente', $reserva->state);
    }

    public function test_end_equal_to_start_is_rejected(): void
    {
        $equipamento = Equipamento::factory()->create();
        $dia = now()->addDay();

        $this->assertRejected('end_date', fn () => Reserva::book(User::factory()->create(), [$equipamento->equipment_id], $dia, $dia));
    }

    public function test_start_in_the_past_is_rejected(): void
    {
        $equipamento = Equipamento::factory()->create();

        $this->assertRejected('start_date', fn () => Reserva::book(User::factory()->create(), [$equipamento->equipment_id], now()->subHour(), now()->addDay()));
    }

    public function test_start_now_is_allowed(): void
    {
        $equipamento = Equipamento::factory()->create();

        $reserva = Reserva::book(User::factory()->create(), [$equipamento->equipment_id], now(), now()->addDay());

        $this->assertSame('pendente', $reserva->state);
    }

    public function test_end_before_start_is_rejected(): void
    {
        $equipamento = Equipamento::factory()->create();

        $this->assertRejected('end_date', fn () => Reserva::book(User::factory()->create(), [$equipamento->equipment_id], now()->addDays(3), now()->addDay()));
    }

    public function test_no_equipment_is_rejected(): void
    {
        $this->assertRejected('equipamentos', fn () => Reserva::book(User::factory()->create(), [], now()->addDay(), now()->addDays(2)));
    }

    public function test_unknown_equipment_is_rejected(): void
    {
        $equipamento = Equipamento::factory()->create();

        $this->assertRejected('equipamentos', fn () => Reserva::book(User::factory()->create(), [$equipamento->equipment_id, 9999], now()->addDay(), now()->addDays(2)));
    }

    public function test_unavailable_equipment_is_rejected_and_named(): void
    {
        $livre = Equipamento::factory()->create();
        $ocupado = Equipamento::factory()->create();
        $aprovada = Reserva::factory()->aprovada()->create(['start_date' => now()->addDay(), 'end_date' => now()->addDays(3)]);
        $aprovada->equipamentos()->attach($ocupado->equipment_id);
        $antes = Reserva::count();

        try {
            Reserva::book(User::factory()->create(), [$livre->equipment_id, $ocupado->equipment_id], now()->addDays(2), now()->addDays(4));
            $this->fail('ValidationException esperada.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString($ocupado->serial_number, $e->errors()['equipamentos'][0]);
        }
        $this->assertSame($antes, Reserva::count());
    }

    public function test_equipment_in_maintenance_is_rejected(): void
    {
        $equipamento = Equipamento::factory()->create();
        Manutencao::factory()->create(['equipment_id' => $equipamento->equipment_id, 'start_date' => now()->subDay(), 'end_date' => null]);

        $this->assertRejected('equipamentos', fn () => Reserva::book(User::factory()->create(), [$equipamento->equipment_id], now()->addDay(), now()->addDays(2)));
    }
}

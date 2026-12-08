<?php

namespace Tests\Feature;

use App\Models\Devolucao;
use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // boundaries must be stable, so every now() returns the same time
        $this->freezeSecond();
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

    public function test_rn01_equipment_cannot_be_in_two_overlapping_approved_reservations(): void
    {
        $equipamento = Equipamento::factory()->create();
        $ids = [$equipamento->equipment_id];
        $a = User::factory()->create();
        $b = User::factory()->create();

        $primeira = Reserva::book($a, $ids, now()->addDays(2), now()->addDays(5));
        $primeira->approve();

        $this->assertRejected('equipamentos', fn () => Reserva::book($b, $ids, now()->addDays(4), now()->addDays(7)));

        // duas pendentes sobrepostas: só a primeira aprovação passa
        $outro = Equipamento::factory()->create();
        $r1 = Reserva::book($a, [$outro->equipment_id], now()->addDays(10), now()->addDays(12));
        $r2 = Reserva::book($b, [$outro->equipment_id], now()->addDays(11), now()->addDays(13));

        $r1->approve();
        $this->assertRejected('equipamentos', fn () => $r2->approve());
        $this->assertSame('pendente', $r2->fresh()->state);
    }

    public function test_rn02_equipment_in_maintenance_cannot_be_reserved(): void
    {
        $equipamento = Equipamento::factory()->create();
        $ids = [$equipamento->equipment_id];
        $user = User::factory()->create();

        $equipamento->startMaintenance('Revisão.', now()->addDays(2), now()->addDays(4));

        $this->assertRejected('equipamentos', fn () => Reserva::book($user, $ids, now()->addDays(3), now()->addDays(5)));

        $reserva = Reserva::book($user, $ids, now()->addDays(5), now()->addDays(6));
        $this->assertSame('pendente', $reserva->state);
    }

    public function test_rn03_end_date_cannot_be_before_start_date(): void
    {
        $equipamento = Equipamento::factory()->create();
        $user = User::factory()->create();

        $this->assertRejected('end_date', fn () => Reserva::book($user, [$equipamento->equipment_id], now()->addDays(3), now()->addDays(2)));
        $this->assertDatabaseCount('reservas', 0);

        // a CHECK constraint só existe em MySQL; nos outros drivers só a validação do modelo é testada
        if (DB::getDriverName() === 'mysql') {
            $this->assertThrows(fn () => DB::table('reservas')->insert([
                'user_id' => $user->user_id,
                'start_date' => now()->addDays(2),
                'end_date' => now()->addDays(2),
                'state' => 'pendente',
                'created_at' => now(),
                'updated_at' => now(),
            ]), QueryException::class);

            $this->expectException(QueryException::class);

            DB::table('reservas')->insert([
                'user_id' => $user->user_id,
                'start_date' => now()->addDays(3),
                'end_date' => now()->addDays(2),
                'state' => 'pendente',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function test_rn04_only_an_approved_reservation_becomes_one_loan(): void
    {
        $equipamento = Equipamento::factory()->create();
        $gestor = User::factory()->gestor()->create();
        $reserva = Reserva::book(User::factory()->create(), [$equipamento->equipment_id], now()->addDay(), now()->addDays(3));

        $this->assertRejected('state', fn () => $reserva->pickUp($gestor));

        $reserva->approve();
        $emprestimo = $reserva->pickUp($gestor);

        $this->assertInstanceOf(Emprestimo::class, $emprestimo);
        $this->assertRejected('state', fn () => $reserva->pickUp($gestor));
        $this->assertSame(1, Emprestimo::count());
    }

    public function test_rn05_each_loan_ends_in_one_return(): void
    {
        $equipamento = Equipamento::factory()->create();
        $gestor = User::factory()->gestor()->create();
        $reserva = Reserva::book(User::factory()->create(), [$equipamento->equipment_id], now()->addDay(), now()->addDays(3));
        $reserva->approve();
        $emprestimo = $reserva->pickUp($gestor);
        $this->assertTrue(Emprestimo::ongoing()->whereKey($emprestimo->getKey())->exists());

        $devolucao = $emprestimo->registerReturn('bom');

        $this->assertInstanceOf(Devolucao::class, $devolucao);
        $this->assertRejected('state', fn () => $emprestimo->registerReturn('bom'));
        $this->assertSame(1, Devolucao::count());
        $this->assertFalse(Emprestimo::ongoing()->whereKey($emprestimo->getKey())->exists());
    }

    public function test_rn06_return_frees_equipment_or_sends_it_to_maintenance(): void
    {
        $gestor = User::factory()->gestor()->create();
        $user = User::factory()->create();

        // bom: volta a disponível
        $bom = Equipamento::factory()->create();
        $reserva = Reserva::book($user, [$bom->equipment_id], now()->addDay(), now()->addDays(3));
        $reserva->approve();
        $emprestimo = $reserva->pickUp($gestor);
        $this->assertSame('emprestado', $bom->fresh()->state);

        $emprestimo->registerReturn('bom');

        $this->assertSame('disponivel', $bom->fresh()->state);

        // danificado: vai para manutenção, com manutenção aberta
        $danificado = Equipamento::factory()->create();
        $reserva = Reserva::book($user, [$danificado->equipment_id], now()->addDay(), now()->addDays(3));
        $reserva->approve();
        $emprestimo = $reserva->pickUp($gestor);

        $emprestimo->registerReturn('danificado');

        $this->assertSame('manutencao', $danificado->fresh()->state);
        $this->assertSame(1, $danificado->manutencoes()->whereNull('end_date')->count());
        $this->assertFalse($danificado->isAvailable(now()->addDays(10), now()->addDays(11)));
    }

    public function test_rn07_loan_past_end_without_return_is_overdue(): void
    {
        $equipamento = Equipamento::factory()->create();
        $gestor = User::factory()->gestor()->create();
        $reserva = Reserva::book(User::factory()->create(), [$equipamento->equipment_id], now()->addDay(), now()->addDays(2));
        $reserva->approve();
        $emprestimo = $reserva->pickUp($gestor);
        $this->travel(3)->days();

        $this->assertTrue(Emprestimo::overdue()->whereKey($emprestimo->getKey())->exists());

        $emprestimo->registerReturn('bom');

        $this->assertFalse(Emprestimo::overdue()->whereKey($emprestimo->getKey())->exists());
    }
}

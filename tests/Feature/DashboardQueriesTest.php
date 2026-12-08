<?php

namespace Tests\Feature;

use App\Models\Devolucao;
use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardQueriesTest extends TestCase
{
    use RefreshDatabase;

    private function emprestimoEndingAt($endDate): Emprestimo
    {
        $emprestimo = Emprestimo::factory()->create();
        $emprestimo->reserva->update(['start_date' => now()->subDays(5), 'end_date' => $endDate]);

        return $emprestimo;
    }

    private function reservaEndingAt($endDate, string $state): Reserva
    {
        return Reserva::factory()->create([
            'state' => $state,
            'start_date' => now()->subDays(5),
            'end_date' => $endDate,
        ]);
    }

    public function test_count_by_state_groups_equipment(): void
    {
        Equipamento::factory()->count(2)->create(['state' => 'disponivel']);
        Equipamento::factory()->create(['state' => 'manutencao']);

        $counts = Equipamento::countByState()->all();
        ksort($counts);

        $this->assertSame(['disponivel' => 2, 'manutencao' => 1], $counts);
    }

    public function test_ongoing_lists_loans_without_return(): void
    {
        $returned = Emprestimo::factory()->create();
        Devolucao::factory()->create(['loan_id' => $returned->loan_id]);
        $ongoing = Emprestimo::factory()->create();

        $this->assertEquals([$ongoing->loan_id], Emprestimo::ongoing()->pluck('loan_id')->all());
    }

    public function test_overdue_is_still_a_subset_of_ongoing(): void
    {
        $late = $this->emprestimoEndingAt(now()->subDay());
        $onTime = $this->emprestimoEndingAt(now()->addDay());

        $ongoing = Emprestimo::ongoing()->pluck('loan_id')->all();
        $overdue = Emprestimo::overdue()->pluck('loan_id')->all();

        $this->assertEqualsCanonicalizing([$late->loan_id, $onTime->loan_id], $ongoing);
        $this->assertEquals([$late->loan_id], $overdue);
    }

    public function test_active_reservations(): void
    {
        $pending = $this->reservaEndingAt(now()->addDay(), 'pendente');
        $approved = $this->reservaEndingAt(now()->addDay(), 'aprovada');
        $this->reservaEndingAt(now()->addDay(), 'cancelada');
        $this->reservaEndingAt(now()->subDay(), 'aprovada');
        $returned = $this->reservaEndingAt(now()->addDay(), 'aprovada');
        $loan = Emprestimo::factory()->create(['reservation_id' => $returned->reservation_id]);
        Devolucao::factory()->create(['loan_id' => $loan->loan_id]);

        $this->assertEqualsCanonicalizing(
            [$pending->reservation_id, $approved->reservation_id],
            Reserva::active()->pluck('reservation_id')->all(),
        );
    }

    public function test_reservations_per_user_with_count(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        Reserva::factory()->count(2)->create(['user_id' => $a->user_id]);

        $this->assertSame(2, User::withCount('reservas')->find($a->user_id)->reservas_count);
        $this->assertSame(0, User::withCount('reservas')->find($b->user_id)->reservas_count);
    }
}

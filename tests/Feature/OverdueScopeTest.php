<?php

namespace Tests\Feature;

use App\Models\Devolucao;
use App\Models\Emprestimo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OverdueScopeTest extends TestCase
{
    use RefreshDatabase;

    private function emprestimoEndingAt($endDate): Emprestimo
    {
        $emprestimo = Emprestimo::factory()->create();
        $emprestimo->reserva->update(['start_date' => now()->subDays(5), 'end_date' => $endDate]);

        return $emprestimo;
    }

    public function test_loan_past_end_date_without_return_is_overdue(): void
    {
        $emprestimo = $this->emprestimoEndingAt(now()->subDay());

        $this->assertContains($emprestimo->loan_id, Emprestimo::overdue()->pluck('loan_id')->all());
    }

    public function test_returned_loan_is_not_overdue(): void
    {
        $emprestimo = $this->emprestimoEndingAt(now()->subDay());
        Devolucao::factory()->create(['loan_id' => $emprestimo->loan_id]);

        $this->assertNotContains($emprestimo->loan_id, Emprestimo::overdue()->pluck('loan_id')->all());
    }

    public function test_loan_still_within_its_dates_is_not_overdue(): void
    {
        $emprestimo = $this->emprestimoEndingAt(now()->addDay());

        $this->assertNotContains($emprestimo->loan_id, Emprestimo::overdue()->pluck('loan_id')->all());
    }
}

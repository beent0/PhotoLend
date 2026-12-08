<?php

namespace Tests\Feature;

use App\Models\Devolucao;
use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Reserva;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReturnTest extends TestCase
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

    /**
     * @return array{Emprestimo, Collection<int, Equipamento>}
     */
    private function loanWithEquipment(): array
    {
        $reserva = Reserva::factory()->aprovada()->create();
        $equipamentos = Equipamento::factory()->count(2)->create(['state' => 'emprestado']);
        $reserva->equipamentos()->attach($equipamentos->modelKeys());
        $emprestimo = Emprestimo::factory()->create(['reservation_id' => $reserva->reservation_id]);

        return [$emprestimo, $equipamentos];
    }

    public function test_good_return_frees_equipment(): void
    {
        [$emprestimo, $equipamentos] = $this->loanWithEquipment();

        $devolucao = $emprestimo->registerReturn('bom', 'Tudo certo.');

        $this->assertSame('bom', $devolucao->final_state);
        $this->assertSame('Tudo certo.', $devolucao->observations);
        $this->assertNotNull($devolucao->returned_at);
        foreach ($equipamentos as $equipamento) {
            $this->assertSame('disponivel', $equipamento->fresh()->state);
        }
        $this->assertDatabaseCount('manutencoes', 0);
    }

    public function test_incomplete_return_frees_equipment(): void
    {
        [$emprestimo, $equipamentos] = $this->loanWithEquipment();

        $emprestimo->registerReturn('incompleto');

        foreach ($equipamentos as $equipamento) {
            $this->assertSame('disponivel', $equipamento->fresh()->state);
        }
        $this->assertDatabaseCount('manutencoes', 0);
    }

    public function test_damaged_return_sends_equipment_to_open_maintenance(): void
    {
        [$emprestimo, $equipamentos] = $this->loanWithEquipment();

        $emprestimo->registerReturn('danificado');

        $this->assertDatabaseCount('manutencoes', 2);
        foreach ($equipamentos as $equipamento) {
            $fresh = $equipamento->fresh();
            $this->assertSame('manutencao', $fresh->state);
            $manutencao = $fresh->manutencoes()->first();
            $this->assertNull($manutencao->end_date);
            $this->assertSame('Reparação após devolução danificada.', $manutencao->motive);
        }
    }

    public function test_invalid_final_state_is_rejected(): void
    {
        [$emprestimo] = $this->loanWithEquipment();

        $this->assertRejected('final_state', fn () => $emprestimo->registerReturn('perdido'));
        $this->assertDatabaseCount('devolucoes', 0);
    }

    public function test_loan_cannot_be_returned_twice(): void
    {
        [$emprestimo] = $this->loanWithEquipment();
        Devolucao::factory()->create(['loan_id' => $emprestimo->loan_id]);

        $this->assertRejected('state', fn () => $emprestimo->registerReturn('bom'));
        $this->assertDatabaseCount('devolucoes', 1);
    }
}

<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Devolucao;
use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Manutencao;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReservaSeeder extends Seeder
{
    public function run(): void
    {
        $utilizadores = User::where('role', Role::Utilizador)->get();
        $gestor = User::where('role', Role::Gestor)->firstOrFail();

        // Each equipment goes in at most one reservation, so RN01 holds.
        // Cameras and lenses first: scenario 8 needs one of them.
        $pool = Equipamento::where('state', 'disponivel')->orderBy('category_id')->get();
        $i = 0;

        $reservar = function (int $inicio, int $fim, string $state, int $quantos) use (&$i, $utilizadores, $pool): array {
            $reserva = Reserva::factory()->create([
                'user_id' => $utilizadores[$i++ % $utilizadores->count()]->user_id,
                'start_date' => now()->addDays($inicio),
                'end_date' => now()->addDays($fim),
                'state' => $state,
            ]);
            $equipamentos = collect(range(1, $quantos))->map(fn () => $pool->shift());
            $reserva->equipamentos()->attach($equipamentos->pluck('equipment_id'));

            return [$reserva, $equipamentos];
        };

        $emprestar = fn (Reserva $reserva) => Emprestimo::factory()->create([
            'reservation_id' => $reserva->reservation_id,
            'manager_id' => $gestor->user_id,
            'picked_up_at' => $reserva->start_date,
        ]);

        // 8. Returned damaged (RN06): equipment goes to open maintenance.
        [$reserva, $equipamentos] = $reservar(-20, -17, 'aprovada', 1);
        $emprestimo = $emprestar($reserva);
        Devolucao::factory()->create([
            'loan_id' => $emprestimo->loan_id,
            'returned_at' => $reserva->end_date,
            'final_state' => 'danificado',
            'observations' => 'Ecrã partido.',
        ]);
        $equipamentos->each->update(['state' => 'manutencao']);
        Manutencao::factory()->create([
            'equipment_id' => $equipamentos->first()->equipment_id,
            'start_date' => $reserva->end_date,
            'end_date' => null,
            'motive' => 'Reparação após devolução danificada.',
        ]);

        // 7. Returned ok: equipment stays disponivel.
        [$reserva] = $reservar(-14, -10, 'aprovada', 1);
        $emprestimo = $emprestar($reserva);
        Devolucao::factory()->create([
            'loan_id' => $emprestimo->loan_id,
            'returned_at' => $reserva->end_date,
            'final_state' => 'bom',
        ]);

        // 6. Overdue (RN07): end date passed, no devolucao.
        [$reserva, $equipamentos] = $reservar(-6, -1, 'aprovada', 1);
        $emprestar($reserva);
        $equipamentos->each->update(['state' => 'emprestado']);

        // 5. In course: picked up, ends in 2 days.
        [$reserva, $equipamentos] = $reservar(-2, 2, 'aprovada', 2);
        $emprestar($reserva);
        $equipamentos->each->update(['state' => 'emprestado']);

        // 4. Cancelled in the past.
        $reservar(-10, -8, 'cancelada', 1);

        // 3. Refused.
        $reservar(4, 6, 'recusada', 1);

        // 2. Approved, not picked up yet.
        $reservar(7, 9, 'aprovada', 1);

        // 1. Pending.
        $reservar(3, 5, 'pendente', 2);
    }
}

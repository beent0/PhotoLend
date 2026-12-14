<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Categoria;
use App\Models\Devolucao;
use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public'); // the seeder copies the photos to the public disk
        $this->seed();
    }

    public function test_seeds_users_categories_and_equipment(): void
    {
        $this->assertSame(1, User::where('role', Role::Administrador)->count());
        $this->assertSame(1, User::where('role', Role::Gestor)->count());
        $this->assertSame(5, User::where('role', Role::Utilizador)->count());
        $this->assertSame(4, Categoria::count());

        foreach (Categoria::withCount('equipamentos')->get() as $categoria) {
            $this->assertSame(3, $categoria->equipamentos_count);
        }
    }

    public function test_every_equipment_has_a_cover_photo(): void
    {
        foreach (Equipamento::with('imagens')->get() as $equipamento) {
            $capa = $equipamento->capa();

            $this->assertNotNull($capa);
            Storage::disk('public')->assertExists($capa->path);
        }
    }

    public function test_reservations_have_equipment_and_none_is_reserved_twice(): void
    {
        $this->assertGreaterThan(0, Reserva::count());

        foreach (Reserva::withCount('equipamentos')->get() as $reserva) {
            $this->assertGreaterThanOrEqual(1, $reserva->equipamentos_count);
        }

        $ids = DB::table('reserva_equipamento')->pluck('equipment_id');
        $this->assertCount($ids->count(), $ids->unique());
    }

    public function test_every_loan_belongs_to_an_approved_reservation(): void
    {
        $this->assertGreaterThan(0, Emprestimo::count());

        foreach (Emprestimo::with('reserva')->get() as $emprestimo) {
            $this->assertSame('aprovada', $emprestimo->reserva->state);
        }
    }

    public function test_there_is_exactly_one_overdue_loan(): void
    {
        $overdue = Emprestimo::overdue()->count();

        $this->assertSame(1, $overdue);
    }

    public function test_damaged_return_sends_equipment_to_open_maintenance(): void
    {
        $devolucao = Devolucao::where('final_state', 'danificado')->first();
        $equipamento = $devolucao->emprestimo->reserva->equipamentos->first();

        $this->assertSame('manutencao', $equipamento->state);
        $this->assertSame(1, $equipamento->manutencoes()->whereNull('end_date')->count());
    }
}

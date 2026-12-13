<?php

namespace Tests\Feature\Api;

use App\Models\Devolucao;
use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmprestimoTest extends TestCase
{
    use RefreshDatabase;

    // ---- Quem pode aceder ----

    public function test_guest_cannot_access_emprestimos(): void
    {
        $this->getJson('/api/emprestimos')->assertUnauthorized();
        $this->postJson('/api/emprestimos', [])->assertUnauthorized();
    }

    public function test_utilizador_cannot_access_emprestimos(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $emprestimo = Emprestimo::factory()->create();
        $reserva = Reserva::factory()->aprovada()->create();

        $this->getJson('/api/emprestimos')->assertForbidden();
        $this->getJson("/api/emprestimos/{$emprestimo->loan_id}")->assertForbidden();
        $this->postJson('/api/emprestimos', ['reservation_id' => $reserva->reservation_id])->assertForbidden();

        $this->assertDatabaseCount('emprestimos', 1);
    }

    // ---- Listar ----

    public function test_gestor_and_admin_list_all_emprestimos(): void
    {
        Emprestimo::factory()->count(3)->create();

        Sanctum::actingAs(User::factory()->gestor()->create());
        $this->getJson('/api/emprestimos')->assertOk()->assertJsonCount(3, 'data');

        Sanctum::actingAs(User::factory()->administrador()->create());
        $this->getJson('/api/emprestimos')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_list_includes_reserva_manager_and_devolucao(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $devolvido = Emprestimo::factory()->create();
        Devolucao::factory()->create(['loan_id' => $devolvido->loan_id, 'final_state' => 'bom']);
        $emCurso = Emprestimo::factory()->create();
        $emCurso->reserva->equipamentos()->attach(Equipamento::factory()->create(['brand' => 'Canon'])->equipment_id);

        $json = $this->getJson('/api/emprestimos?per_page=10')->assertOk();

        $porId = [];
        foreach ($json->json('data') as $item) {
            $porId[$item['loan_id']] = $item;
        }
        $this->assertSame($emCurso->manager_id, $porId[$emCurso->loan_id]['manager']['user_id']);
        $this->assertSame($emCurso->reservation_id, $porId[$emCurso->loan_id]['reserva']['reservation_id']);
        $this->assertSame('Canon', $porId[$emCurso->loan_id]['reserva']['equipamentos'][0]['brand']);
        $this->assertNull($porId[$emCurso->loan_id]['devolucao']);
        $this->assertSame('bom', $porId[$devolvido->loan_id]['devolucao']['final_state']);
    }

    public function test_list_is_sorted_by_pickup_newest_first(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $antigo = Emprestimo::factory()->create(['picked_up_at' => now()->subDays(3)]);
        $novo = Emprestimo::factory()->create(['picked_up_at' => now()->subDay()]);

        $this->getJson('/api/emprestimos')
            ->assertOk()
            ->assertJsonPath('data.0.loan_id', $novo->loan_id)
            ->assertJsonPath('data.1.loan_id', $antigo->loan_id);
    }

    public function test_list_can_be_filtered_by_ongoing_and_overdue(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());

        // devolvido
        $devolvido = Emprestimo::factory()->create();
        Devolucao::factory()->create(['loan_id' => $devolvido->loan_id]);

        // em curso, ainda dentro do prazo
        $emCurso = Emprestimo::factory()->create();

        // em atraso: a reserva já acabou e não foi devolvido
        $reservaAntiga = Reserva::factory()->aprovada()->create(['start_date' => now()->subDays(5), 'end_date' => now()->subDay()]);
        $atrasado = Emprestimo::factory()->create(['reservation_id' => $reservaAntiga->reservation_id]);

        $this->getJson('/api/emprestimos')->assertOk()->assertJsonCount(3, 'data');

        $this->getJson('/api/emprestimos?em_curso=1')->assertOk()->assertJsonCount(2, 'data');

        $this->getJson('/api/emprestimos?atrasados=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.loan_id', $atrasado->loan_id);
    }

    public function test_list_is_paginated(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        Emprestimo::factory()->count(3)->create();

        $this->getJson('/api/emprestimos?per_page=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/emprestimos?per_page=101')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    // ---- Ver um ----

    public function test_gestor_sees_one_emprestimo(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $emprestimo = Emprestimo::factory()->create();

        $this->getJson("/api/emprestimos/{$emprestimo->loan_id}")
            ->assertOk()
            ->assertJsonPath('data.loan_id', $emprestimo->loan_id)
            ->assertJsonPath('data.reserva.reservation_id', $emprestimo->reservation_id)
            ->assertJsonPath('data.manager.user_id', $emprestimo->manager_id)
            ->assertJsonPath('data.devolucao', null);
    }

    public function test_unknown_emprestimo_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());

        $this->getJson('/api/emprestimos/999')->assertNotFound();
    }

    // ---- Levantamento ----

    public function test_gestor_and_admin_pick_up_an_approved_reserva(): void
    {
        foreach (['gestor', 'administrador'] as $role) {
            $quem = User::factory()->create(['role' => $role]);
            Sanctum::actingAs($quem);
            $reserva = Reserva::factory()->aprovada()->create();
            $equipamento = Equipamento::factory()->create();
            $reserva->equipamentos()->attach($equipamento->equipment_id);

            $this->postJson('/api/emprestimos', ['reservation_id' => $reserva->reservation_id])
                ->assertCreated()
                ->assertJsonPath('data.reservation_id', $reserva->reservation_id)
                ->assertJsonPath('data.manager_id', $quem->user_id)
                ->assertJsonPath('data.reserva.equipamentos.0.equipment_id', $equipamento->equipment_id)
                ->assertJsonPath('data.devolucao', null);

            $this->assertDatabaseHas('emprestimos', ['reservation_id' => $reserva->reservation_id, 'manager_id' => $quem->user_id]);
            $this->assertDatabaseHas('equipamentos', ['equipment_id' => $equipamento->equipment_id, 'state' => 'emprestado']);
        }
    }

    public function test_pickup_requires_an_existing_reserva(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());

        $this->postJson('/api/emprestimos', [])->assertUnprocessable()->assertJsonValidationErrors('reservation_id');
        $this->postJson('/api/emprestimos', ['reservation_id' => 999])->assertUnprocessable()->assertJsonValidationErrors('reservation_id');

        $this->assertDatabaseCount('emprestimos', 0);
    }

    public function test_pickup_follows_the_model_rules(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());

        // só reservas aprovadas
        $pendente = Reserva::factory()->create(['state' => 'pendente']);
        $this->postJson('/api/emprestimos', ['reservation_id' => $pendente->reservation_id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('state');

        // reserva já levantada
        $levantada = Emprestimo::factory()->create();
        $this->postJson('/api/emprestimos', ['reservation_id' => $levantada->reservation_id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('state');

        $this->assertDatabaseCount('emprestimos', 1);
    }

    public function test_there_is_no_update_or_delete(): void
    {
        Sanctum::actingAs(User::factory()->administrador()->create());
        $emprestimo = Emprestimo::factory()->create();
        $url = "/api/emprestimos/{$emprestimo->loan_id}";

        $this->putJson($url, [])->assertStatus(405);
        $this->patchJson($url, [])->assertStatus(405);
        $this->deleteJson($url)->assertStatus(405);
    }
}

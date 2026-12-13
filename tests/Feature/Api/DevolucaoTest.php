<?php

namespace Tests\Feature\Api;

use App\Models\Devolucao;
use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DevolucaoTest extends TestCase
{
    use RefreshDatabase;

    // ---- Quem pode aceder ----

    public function test_guest_cannot_access_devolucoes(): void
    {
        $this->getJson('/api/devolucoes')->assertUnauthorized();
        $this->postJson('/api/devolucoes', [])->assertUnauthorized();
    }

    public function test_utilizador_cannot_access_devolucoes(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $devolucao = Devolucao::factory()->create();
        $emprestimo = Emprestimo::factory()->create();

        $this->getJson('/api/devolucoes')->assertForbidden();
        $this->getJson("/api/devolucoes/{$devolucao->return_id}")->assertForbidden();
        $this->postJson('/api/devolucoes', ['loan_id' => $emprestimo->loan_id, 'final_state' => 'bom'])->assertForbidden();

        $this->assertDatabaseCount('devolucoes', 1);
    }

    // ---- Listar ----

    public function test_gestor_and_admin_list_all_devolucoes(): void
    {
        Devolucao::factory()->count(3)->create();

        Sanctum::actingAs(User::factory()->gestor()->create());
        $this->getJson('/api/devolucoes')->assertOk()->assertJsonCount(3, 'data');

        Sanctum::actingAs(User::factory()->administrador()->create());
        $this->getJson('/api/devolucoes')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_list_includes_the_emprestimo_with_its_reserva(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $emprestimo = Emprestimo::factory()->create();
        $emprestimo->reserva->equipamentos()->attach(Equipamento::factory()->create(['brand' => 'Canon'])->equipment_id);
        Devolucao::factory()->create(['loan_id' => $emprestimo->loan_id, 'final_state' => 'incompleto']);

        $this->getJson('/api/devolucoes')
            ->assertOk()
            ->assertJsonPath('data.0.final_state', 'incompleto')
            ->assertJsonPath('data.0.emprestimo.loan_id', $emprestimo->loan_id)
            ->assertJsonPath('data.0.emprestimo.reserva.user.user_id', $emprestimo->reserva->user_id)
            ->assertJsonPath('data.0.emprestimo.reserva.equipamentos.0.brand', 'Canon');
    }

    public function test_list_is_sorted_by_return_newest_first(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $antiga = Devolucao::factory()->create(['returned_at' => now()->subDays(3)]);
        $nova = Devolucao::factory()->create(['returned_at' => now()->subDay()]);

        $this->getJson('/api/devolucoes')
            ->assertOk()
            ->assertJsonPath('data.0.return_id', $nova->return_id)
            ->assertJsonPath('data.1.return_id', $antiga->return_id);
    }

    public function test_list_can_be_filtered_by_final_state_and_paginated(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        Devolucao::factory()->create(['final_state' => 'bom']);
        Devolucao::factory()->create(['final_state' => 'danificado']);
        Devolucao::factory()->create(['final_state' => 'danificado']);

        $this->getJson('/api/devolucoes?final_state=danificado')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/devolucoes?final_state=partido')->assertUnprocessable()->assertJsonValidationErrors('final_state');
        $this->getJson('/api/devolucoes?per_page=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/devolucoes?per_page=101')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    // ---- Ver uma ----

    public function test_gestor_sees_one_devolucao(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $devolucao = Devolucao::factory()->create(['observations' => 'Sem tampa.']);

        $this->getJson("/api/devolucoes/{$devolucao->return_id}")
            ->assertOk()
            ->assertJsonPath('data.return_id', $devolucao->return_id)
            ->assertJsonPath('data.observations', 'Sem tampa.')
            ->assertJsonPath('data.emprestimo.loan_id', $devolucao->loan_id);
    }

    public function test_unknown_devolucao_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());

        $this->getJson('/api/devolucoes/999')->assertNotFound();
    }

    // ---- Devolução ----

    public function test_return_in_good_state_frees_the_equipment(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $emprestimo = Emprestimo::factory()->create();
        $equipamento = Equipamento::factory()->create(['state' => 'emprestado']);
        $emprestimo->reserva->equipamentos()->attach($equipamento->equipment_id);

        $this->postJson('/api/devolucoes', ['loan_id' => $emprestimo->loan_id, 'final_state' => 'bom', 'observations' => 'Tudo certo.'])
            ->assertCreated()
            ->assertJsonPath('data.loan_id', $emprestimo->loan_id)
            ->assertJsonPath('data.final_state', 'bom')
            ->assertJsonPath('data.observations', 'Tudo certo.')
            ->assertJsonPath('data.emprestimo.loan_id', $emprestimo->loan_id);

        $this->assertDatabaseHas('devolucoes', ['loan_id' => $emprestimo->loan_id, 'final_state' => 'bom']);
        $this->assertDatabaseHas('equipamentos', ['equipment_id' => $equipamento->equipment_id, 'state' => 'disponivel']);
    }

    public function test_damaged_return_sends_the_equipment_to_maintenance(): void
    {
        Sanctum::actingAs(User::factory()->administrador()->create());
        $emprestimo = Emprestimo::factory()->create();
        $equipamento = Equipamento::factory()->create(['state' => 'emprestado']);
        $emprestimo->reserva->equipamentos()->attach($equipamento->equipment_id);

        $this->postJson('/api/devolucoes', ['loan_id' => $emprestimo->loan_id, 'final_state' => 'danificado'])
            ->assertCreated()
            ->assertJsonPath('data.final_state', 'danificado');

        $this->assertDatabaseHas('equipamentos', ['equipment_id' => $equipamento->equipment_id, 'state' => 'manutencao']);
        $this->assertDatabaseHas('manutencoes', ['equipment_id' => $equipamento->equipment_id]);
    }

    public function test_return_requires_a_loan_and_a_final_state(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());

        $this->postJson('/api/devolucoes', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['loan_id', 'final_state']);

        $this->postJson('/api/devolucoes', ['loan_id' => 999, 'final_state' => 'bom'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('loan_id');

        $this->assertDatabaseCount('devolucoes', 0);
    }

    public function test_return_follows_the_model_rules(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $emprestimo = Emprestimo::factory()->create();

        // estado final inválido
        $this->postJson('/api/devolucoes', ['loan_id' => $emprestimo->loan_id, 'final_state' => 'partido'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('final_state');

        // empréstimo já devolvido
        Devolucao::factory()->create(['loan_id' => $emprestimo->loan_id]);
        $this->postJson('/api/devolucoes', ['loan_id' => $emprestimo->loan_id, 'final_state' => 'bom'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('state');

        $this->assertDatabaseCount('devolucoes', 1);
    }

    public function test_there_is_no_update_or_delete(): void
    {
        Sanctum::actingAs(User::factory()->administrador()->create());
        $devolucao = Devolucao::factory()->create();
        $url = "/api/devolucoes/{$devolucao->return_id}";

        $this->putJson($url, [])->assertStatus(405);
        $this->patchJson($url, [])->assertStatus(405);
        $this->deleteJson($url)->assertStatus(405);
    }
}

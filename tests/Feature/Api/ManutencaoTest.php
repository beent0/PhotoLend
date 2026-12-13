<?php

namespace Tests\Feature\Api;

use App\Models\Equipamento;
use App\Models\Manutencao;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ManutencaoTest extends TestCase
{
    use RefreshDatabase;

    // ---- Quem pode aceder ----

    public function test_guest_cannot_access_manutencoes(): void
    {
        $this->getJson('/api/manutencoes')->assertUnauthorized();
        $this->postJson('/api/manutencoes', [])->assertUnauthorized();
    }

    public function test_utilizador_cannot_access_manutencoes(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $manutencao = Manutencao::factory()->create();
        $equipamento = Equipamento::factory()->create();

        $this->getJson('/api/manutencoes')->assertForbidden();
        $this->getJson("/api/manutencoes/{$manutencao->maintenance_id}")->assertForbidden();
        $this->postJson('/api/manutencoes', ['equipment_id' => $equipamento->equipment_id, 'motive' => 'Teste', 'start_date' => now()->toDateTimeString()])->assertForbidden();
        $this->postJson("/api/manutencoes/{$manutencao->maintenance_id}/terminar")->assertForbidden();

        $this->assertDatabaseCount('manutencoes', 1);
    }

    // ---- Listar ----

    public function test_gestor_and_admin_list_all_manutencoes(): void
    {
        Manutencao::factory()->count(3)->create();

        Sanctum::actingAs(User::factory()->gestor()->create());
        $this->getJson('/api/manutencoes')->assertOk()->assertJsonCount(3, 'data');

        Sanctum::actingAs(User::factory()->administrador()->create());
        $this->getJson('/api/manutencoes')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_list_includes_the_equipamento_and_is_sorted_newest_first(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $antiga = Manutencao::factory()->create(['start_date' => now()->subDays(5), 'end_date' => now()->subDays(4)]);
        $nova = Manutencao::factory()->create([
            'equipment_id' => Equipamento::factory()->create(['brand' => 'Canon'])->equipment_id,
            'start_date' => now()->subDay(),
            'end_date' => null,
        ]);

        $this->getJson('/api/manutencoes')
            ->assertOk()
            ->assertJsonPath('data.0.maintenance_id', $nova->maintenance_id)
            ->assertJsonPath('data.0.equipamento.brand', 'Canon')
            ->assertJsonPath('data.1.maintenance_id', $antiga->maintenance_id);
    }

    public function test_list_can_be_filtered_by_equipamento_and_paginated(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $equipamento = Equipamento::factory()->create();
        Manutencao::factory()->count(2)->create(['equipment_id' => $equipamento->equipment_id]);
        Manutencao::factory()->create();

        $this->getJson("/api/manutencoes?equipment_id={$equipamento->equipment_id}")->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/manutencoes?per_page=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/manutencoes?per_page=101')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    // ---- Ver uma ----

    public function test_gestor_sees_one_manutencao(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $manutencao = Manutencao::factory()->create(['motive' => 'Limpeza do sensor.']);

        $this->getJson("/api/manutencoes/{$manutencao->maintenance_id}")
            ->assertOk()
            ->assertJsonPath('data.maintenance_id', $manutencao->maintenance_id)
            ->assertJsonPath('data.motive', 'Limpeza do sensor.')
            ->assertJsonPath('data.equipamento.equipment_id', $manutencao->equipment_id);
    }

    public function test_unknown_manutencao_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());

        $this->getJson('/api/manutencoes/999')->assertNotFound();
    }

    // ---- Agendar ----

    public function test_maintenance_starting_now_sends_the_equipment_to_maintenance(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $equipamento = Equipamento::factory()->create();

        $this->postJson('/api/manutencoes', [
            'equipment_id' => $equipamento->equipment_id,
            'motive' => 'Limpeza do sensor.',
            'start_date' => now()->subHour()->toDateTimeString(),
            'end_date' => now()->addDays(3)->toDateTimeString(),
        ])
            ->assertCreated()
            ->assertJsonPath('data.equipment_id', $equipamento->equipment_id)
            ->assertJsonPath('data.motive', 'Limpeza do sensor.')
            ->assertJsonPath('data.equipamento.state', 'manutencao');

        $this->assertDatabaseHas('manutencoes', ['equipment_id' => $equipamento->equipment_id, 'motive' => 'Limpeza do sensor.']);
        $this->assertDatabaseHas('equipamentos', ['equipment_id' => $equipamento->equipment_id, 'state' => 'manutencao']);
    }

    public function test_future_maintenance_without_end_keeps_the_state(): void
    {
        Sanctum::actingAs(User::factory()->administrador()->create());
        $equipamento = Equipamento::factory()->create();

        $this->postJson('/api/manutencoes', [
            'equipment_id' => $equipamento->equipment_id,
            'motive' => 'Revisão.',
            'start_date' => now()->addDays(5)->toDateTimeString(),
        ])
            ->assertCreated()
            ->assertJsonPath('data.end_date', null);

        $this->assertDatabaseHas('equipamentos', ['equipment_id' => $equipamento->equipment_id, 'state' => 'disponivel']);
    }

    public function test_store_requires_equipment_motive_and_start(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());

        $this->postJson('/api/manutencoes', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['equipment_id', 'motive', 'start_date']);

        $this->postJson('/api/manutencoes', ['equipment_id' => 999, 'motive' => 'Teste', 'start_date' => 'ontem'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['equipment_id', 'start_date']);

        $this->assertDatabaseCount('manutencoes', 0);
    }

    public function test_store_follows_the_model_rules(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $equipamento = Equipamento::factory()->create();

        // fim antes do início
        $this->postJson('/api/manutencoes', [
            'equipment_id' => $equipamento->equipment_id,
            'motive' => 'Teste',
            'start_date' => now()->addDays(2)->toDateTimeString(),
            'end_date' => now()->addDay()->toDateTimeString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('end_date');

        // reserva aprovada no período
        $reserva = Reserva::factory()->create(['state' => 'aprovada', 'start_date' => now()->addDays(3), 'end_date' => now()->addDays(5)]);
        $reserva->equipamentos()->attach($equipamento->equipment_id);
        $this->postJson('/api/manutencoes', [
            'equipment_id' => $equipamento->equipment_id,
            'motive' => 'Teste',
            'start_date' => now()->addDays(4)->toDateTimeString(),
            'end_date' => now()->addDays(6)->toDateTimeString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('start_date');

        $this->assertDatabaseCount('manutencoes', 0);
    }

    // ---- Terminar ----

    public function test_finish_frees_the_equipment(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $equipamento = Equipamento::factory()->create(['state' => 'manutencao']);
        $manutencao = Manutencao::factory()->create([
            'equipment_id' => $equipamento->equipment_id,
            'start_date' => now()->subDays(2),
            'end_date' => null,
        ]);

        $this->postJson("/api/manutencoes/{$manutencao->maintenance_id}/terminar")
            ->assertOk()
            ->assertJsonPath('data.maintenance_id', $manutencao->maintenance_id)
            ->assertJsonPath('data.equipamento.state', 'disponivel');

        $this->assertNotNull($manutencao->fresh()->end_date);
        $this->assertDatabaseHas('equipamentos', ['equipment_id' => $equipamento->equipment_id, 'state' => 'disponivel']);
    }

    public function test_finish_follows_the_model_rules(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());

        // já terminada
        $terminada = Manutencao::factory()->create(['start_date' => now()->subDays(3), 'end_date' => now()->subDay()]);
        $this->postJson("/api/manutencoes/{$terminada->maintenance_id}/terminar")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');

        // ainda não começou
        $futura = Manutencao::factory()->create(['start_date' => now()->addDays(2), 'end_date' => now()->addDays(4)]);
        $this->postJson("/api/manutencoes/{$futura->maintenance_id}/terminar")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_date');
    }

    // ---- Corrigir ----

    public function test_patch_corrects_the_motive_and_moves_the_end(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $manutencao = Manutencao::factory()->create(['start_date' => now()->subDay(), 'end_date' => now()->addDays(2), 'motive' => 'Limpza']);
        $novoFim = now()->addDays(5)->startOfSecond();

        $this->patchJson("/api/manutencoes/{$manutencao->maintenance_id}", ['motive' => 'Limpeza', 'end_date' => $novoFim->toDateTimeString()])
            ->assertOk()
            ->assertJsonPath('data.motive', 'Limpeza');

        $this->assertDatabaseHas('manutencoes', ['maintenance_id' => $manutencao->maintenance_id, 'motive' => 'Limpeza']);
        $this->assertTrue($manutencao->fresh()->end_date->equalTo($novoFim));
    }

    public function test_patch_can_make_the_maintenance_open_ended(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $manutencao = Manutencao::factory()->create(['start_date' => now()->subDay(), 'end_date' => now()->addDays(2)]);

        $this->patchJson("/api/manutencoes/{$manutencao->maintenance_id}", ['end_date' => null])
            ->assertOk()
            ->assertJsonPath('data.end_date', null);
    }

    public function test_patch_ignores_equipment_and_start(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $manutencao = Manutencao::factory()->create(['start_date' => now()->subDay(), 'end_date' => now()->addDays(2)]);
        $outro = Equipamento::factory()->create();

        $this->patchJson("/api/manutencoes/{$manutencao->maintenance_id}", ['equipment_id' => $outro->equipment_id, 'start_date' => now()->toDateTimeString(), 'motive' => 'Novo'])
            ->assertOk();

        $this->assertSame($manutencao->equipment_id, $manutencao->fresh()->equipment_id);
        $this->assertTrue($manutencao->fresh()->start_date->equalTo($manutencao->start_date));
    }

    public function test_patch_validates_the_format(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $manutencao = Manutencao::factory()->create();

        $this->patchJson("/api/manutencoes/{$manutencao->maintenance_id}", ['motive' => '', 'end_date' => 'amanhã'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['motive', 'end_date']);
    }

    public function test_patch_follows_the_model_rules(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $manutencao = Manutencao::factory()->create(['start_date' => now()->subDay(), 'end_date' => now()->addDays(2)]);
        $url = "/api/manutencoes/{$manutencao->maintenance_id}";

        // fim antes do início
        $this->patchJson($url, ['end_date' => now()->subDays(2)->toDateTimeString()])->assertUnprocessable()->assertJsonValidationErrors('end_date');

        // fim já passado: para terminar usa-se /terminar
        $this->patchJson($url, ['end_date' => now()->subHour()->toDateTimeString()])->assertUnprocessable()->assertJsonValidationErrors('end_date');

        // reserva aprovada no período alargado
        $reserva = Reserva::factory()->create(['state' => 'aprovada', 'start_date' => now()->addDays(4), 'end_date' => now()->addDays(6)]);
        $reserva->equipamentos()->attach($manutencao->equipment_id);
        $this->patchJson($url, ['end_date' => now()->addDays(5)->toDateTimeString()])->assertUnprocessable()->assertJsonValidationErrors('end_date');
        $this->patchJson($url, ['end_date' => null])->assertUnprocessable()->assertJsonValidationErrors('end_date');

        // já terminada
        $terminada = Manutencao::factory()->create(['start_date' => now()->subDays(3), 'end_date' => now()->subDay()]);
        $this->patchJson("/api/manutencoes/{$terminada->maintenance_id}", ['motive' => 'Novo'])->assertUnprocessable()->assertJsonValidationErrors('end_date');
    }

    // ---- Apagar ----

    public function test_delete_removes_a_maintenance_that_has_not_started(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $manutencao = Manutencao::factory()->create(['start_date' => now()->addDays(2), 'end_date' => now()->addDays(4)]);

        $this->deleteJson("/api/manutencoes/{$manutencao->maintenance_id}")->assertNoContent();

        $this->assertDatabaseMissing('manutencoes', ['maintenance_id' => $manutencao->maintenance_id]);
    }

    public function test_delete_is_refused_once_the_maintenance_started(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $emCurso = Manutencao::factory()->create(['start_date' => now()->subDay(), 'end_date' => null]);
        $terminada = Manutencao::factory()->create(['start_date' => now()->subDays(3), 'end_date' => now()->subDay()]);

        $this->deleteJson("/api/manutencoes/{$emCurso->maintenance_id}")->assertStatus(409);
        $this->deleteJson("/api/manutencoes/{$terminada->maintenance_id}")->assertStatus(409);

        $this->assertDatabaseCount('manutencoes', 2);
    }

    public function test_utilizador_cannot_patch_or_delete(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $manutencao = Manutencao::factory()->create();
        $url = "/api/manutencoes/{$manutencao->maintenance_id}";

        $this->patchJson($url, ['motive' => 'Novo'])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();

        $this->assertDatabaseCount('manutencoes', 1);
    }

    public function test_put_is_not_allowed(): void
    {
        Sanctum::actingAs(User::factory()->administrador()->create());
        $manutencao = Manutencao::factory()->create();

        $this->putJson("/api/manutencoes/{$manutencao->maintenance_id}", [])->assertStatus(405);
    }
}

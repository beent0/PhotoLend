<?php

namespace Tests\Feature\Api;

use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Manutencao;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReservaTest extends TestCase
{
    use RefreshDatabase;

    // Dados válidos para criar uma reserva no futuro
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'equipamentos' => [Equipamento::factory()->create()->equipment_id],
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'observations' => 'Para o casamento.',
        ], $overrides);
    }

    // ---- Listar ----

    public function test_guest_cannot_list_reservas(): void
    {
        $this->getJson('/api/reservas')->assertUnauthorized();
    }

    public function test_utilizador_only_sees_his_own_reservas(): void
    {
        $utilizador = User::factory()->create();
        Sanctum::actingAs($utilizador);
        $minha = Reserva::factory()->create(['user_id' => $utilizador->user_id]);
        Reserva::factory()->create();

        $this->getJson('/api/reservas')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reservation_id', $minha->reservation_id);
    }

    public function test_gestor_and_admin_see_all_reservas(): void
    {
        Reserva::factory()->count(3)->create();

        Sanctum::actingAs(User::factory()->gestor()->create());
        $this->getJson('/api/reservas')->assertOk()->assertJsonCount(3, 'data');

        Sanctum::actingAs(User::factory()->administrador()->create());
        $this->getJson('/api/reservas')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_list_includes_user_and_equipamentos(): void
    {
        $gestor = User::factory()->gestor()->create();
        Sanctum::actingAs($gestor);
        $equipamento = Equipamento::factory()->create(['brand' => 'Canon']);
        $reserva = Reserva::factory()->create();
        $reserva->equipamentos()->attach($equipamento->equipment_id);

        $this->getJson('/api/reservas')
            ->assertOk()
            ->assertJsonPath('data.0.user.user_id', $reserva->user_id)
            ->assertJsonPath('data.0.equipamentos.0.brand', 'Canon');
    }

    public function test_list_is_sorted_by_start_date_newest_first(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $antiga = Reserva::factory()->create(['start_date' => now()->addDays(2), 'end_date' => now()->addDays(3)]);
        $nova = Reserva::factory()->create(['start_date' => now()->addDays(10), 'end_date' => now()->addDays(11)]);

        $this->getJson('/api/reservas')
            ->assertOk()
            ->assertJsonPath('data.0.reservation_id', $nova->reservation_id)
            ->assertJsonPath('data.1.reservation_id', $antiga->reservation_id);
    }

    public function test_list_can_be_filtered_by_state_and_paginated(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        Reserva::factory()->create(['state' => 'pendente']);
        Reserva::factory()->create(['state' => 'aprovada']);
        Reserva::factory()->create(['state' => 'aprovada']);

        $this->getJson('/api/reservas?state=aprovada')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/reservas?state=voando')->assertUnprocessable()->assertJsonValidationErrors('state');
        $this->getJson('/api/reservas?per_page=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/reservas?per_page=101')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    // ---- Ver uma ----

    public function test_owner_sees_his_reserva(): void
    {
        $utilizador = User::factory()->create();
        Sanctum::actingAs($utilizador);
        $reserva = Reserva::factory()->create(['user_id' => $utilizador->user_id, 'observations' => 'Casamento']);

        $this->getJson("/api/reservas/{$reserva->reservation_id}")
            ->assertOk()
            ->assertJsonPath('data.reservation_id', $reserva->reservation_id)
            ->assertJsonPath('data.observations', 'Casamento')
            ->assertJsonPath('data.user.user_id', $utilizador->user_id);
    }

    public function test_utilizador_cannot_see_someone_elses_reserva(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $reserva = Reserva::factory()->create();

        $this->getJson("/api/reservas/{$reserva->reservation_id}")->assertForbidden();
    }

    public function test_gestor_and_admin_see_any_reserva(): void
    {
        $reserva = Reserva::factory()->create();

        Sanctum::actingAs(User::factory()->gestor()->create());
        $this->getJson("/api/reservas/{$reserva->reservation_id}")->assertOk();

        Sanctum::actingAs(User::factory()->administrador()->create());
        $this->getJson("/api/reservas/{$reserva->reservation_id}")->assertOk();
    }

    public function test_unknown_reserva_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/reservas/999')->assertNotFound();
    }

    // ---- Criar ----

    public function test_guest_cannot_create_a_reserva(): void
    {
        $this->postJson('/api/reservas', $this->payload())->assertUnauthorized();
    }

    public function test_any_user_creates_a_pending_reserva_in_his_own_name(): void
    {
        $utilizador = User::factory()->create();
        Sanctum::actingAs($utilizador);
        $data = $this->payload();

        $this->postJson('/api/reservas', $data)
            ->assertCreated()
            ->assertJsonPath('data.state', 'pendente')
            ->assertJsonPath('data.user_id', $utilizador->user_id)
            ->assertJsonPath('data.observations', 'Para o casamento.')
            ->assertJsonPath('data.equipamentos.0.equipment_id', $data['equipamentos'][0]);

        $this->assertDatabaseHas('reservas', ['user_id' => $utilizador->user_id, 'state' => 'pendente']);
        $this->assertDatabaseHas('reserva_equipamento', ['equipment_id' => $data['equipamentos'][0]]);
    }

    public function test_create_ignores_a_user_id_sent_by_the_client(): void
    {
        $utilizador = User::factory()->create();
        $outro = User::factory()->create();
        Sanctum::actingAs($utilizador);

        $this->postJson('/api/reservas', $this->payload(['user_id' => $outro->user_id, 'state' => 'aprovada']))
            ->assertCreated()
            ->assertJsonPath('data.user_id', $utilizador->user_id)
            ->assertJsonPath('data.state', 'pendente');
    }

    public function test_create_requires_equipamentos_and_dates(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/reservas', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['equipamentos', 'start_date', 'end_date']);

        $this->postJson('/api/reservas', $this->payload(['equipamentos' => []]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('equipamentos');
    }

    public function test_create_shows_the_model_rules_as_422(): void
    {
        Sanctum::actingAs(User::factory()->create());

        // início no passado
        $this->postJson('/api/reservas', $this->payload(['start_date' => now()->subDay()->format('Y-m-d H:i:s')]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_date');

        // fim antes do início
        $this->postJson('/api/reservas', $this->payload(['end_date' => now()->addDay()->format('Y-m-d H:i:s')]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');

        // equipamento que não existe
        $this->postJson('/api/reservas', $this->payload(['equipamentos' => [999]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('equipamentos');

        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_create_rejects_equipment_that_is_not_available(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipamento = Equipamento::factory()->create();
        Manutencao::factory()->create([
            'equipment_id' => $equipamento->equipment_id,
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(10),
        ]);

        $this->postJson('/api/reservas', $this->payload(['equipamentos' => [$equipamento->equipment_id]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('equipamentos');

        $this->assertDatabaseCount('reservas', 0);
    }

    // ---- Aprovar e recusar ----

    public function test_gestor_and_admin_approve_a_pending_reserva(): void
    {
        foreach (['gestor', 'administrador'] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role]));
            $reserva = Reserva::factory()->create(['state' => 'pendente']);
            $reserva->equipamentos()->attach(Equipamento::factory()->create()->equipment_id);

            $this->postJson("/api/reservas/{$reserva->reservation_id}/aprovar")
                ->assertOk()
                ->assertJsonPath('data.state', 'aprovada');

            $this->assertDatabaseHas('reservas', ['reservation_id' => $reserva->reservation_id, 'state' => 'aprovada']);
        }
    }

    public function test_gestor_refuses_a_pending_reserva(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $reserva = Reserva::factory()->create(['state' => 'pendente']);

        $this->postJson("/api/reservas/{$reserva->reservation_id}/recusar")
            ->assertOk()
            ->assertJsonPath('data.state', 'recusada');
    }

    public function test_utilizador_cannot_approve_or_refuse(): void
    {
        $utilizador = User::factory()->create();
        Sanctum::actingAs($utilizador);
        $reserva = Reserva::factory()->create(['user_id' => $utilizador->user_id, 'state' => 'pendente']);

        $this->postJson("/api/reservas/{$reserva->reservation_id}/aprovar")->assertForbidden();
        $this->postJson("/api/reservas/{$reserva->reservation_id}/recusar")->assertForbidden();

        $this->assertDatabaseHas('reservas', ['reservation_id' => $reserva->reservation_id, 'state' => 'pendente']);
    }

    public function test_only_pending_reservas_can_be_approved_or_refused(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $reserva = Reserva::factory()->create(['state' => 'recusada']);

        $this->postJson("/api/reservas/{$reserva->reservation_id}/aprovar")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('state');
        $this->postJson("/api/reservas/{$reserva->reservation_id}/recusar")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('state');
    }

    public function test_approve_fails_when_the_equipment_became_unavailable(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $equipamento = Equipamento::factory()->create(['state' => 'inativo']);
        $reserva = Reserva::factory()->create(['state' => 'pendente']);
        $reserva->equipamentos()->attach($equipamento->equipment_id);

        $this->postJson("/api/reservas/{$reserva->reservation_id}/aprovar")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('equipamentos');

        $this->assertDatabaseHas('reservas', ['reservation_id' => $reserva->reservation_id, 'state' => 'pendente']);
    }

    // ---- Cancelar ----

    public function test_owner_cancels_his_reserva_and_the_row_is_kept(): void
    {
        $utilizador = User::factory()->create();
        Sanctum::actingAs($utilizador);
        $reserva = Reserva::factory()->create(['user_id' => $utilizador->user_id, 'state' => 'pendente']);

        $this->deleteJson("/api/reservas/{$reserva->reservation_id}")
            ->assertOk()
            ->assertJsonPath('data.state', 'cancelada');

        $this->assertDatabaseHas('reservas', ['reservation_id' => $reserva->reservation_id, 'state' => 'cancelada']);
    }

    public function test_gestor_and_admin_can_cancel_any_reserva(): void
    {
        foreach (['gestor', 'administrador'] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role]));
            $reserva = Reserva::factory()->create(['state' => 'aprovada']);

            $this->deleteJson("/api/reservas/{$reserva->reservation_id}")
                ->assertOk()
                ->assertJsonPath('data.state', 'cancelada');
        }
    }

    public function test_utilizador_cannot_cancel_someone_elses_reserva(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $reserva = Reserva::factory()->create(['state' => 'pendente']);

        $this->deleteJson("/api/reservas/{$reserva->reservation_id}")->assertForbidden();

        $this->assertDatabaseHas('reservas', ['reservation_id' => $reserva->reservation_id, 'state' => 'pendente']);
    }

    public function test_cancel_follows_the_model_rules(): void
    {
        $utilizador = User::factory()->create();
        Sanctum::actingAs($utilizador);

        // já recusada
        $recusada = Reserva::factory()->create(['user_id' => $utilizador->user_id, 'state' => 'recusada']);
        $this->deleteJson("/api/reservas/{$recusada->reservation_id}")->assertUnprocessable()->assertJsonValidationErrors('state');

        // já levantada
        $levantada = Reserva::factory()->create(['user_id' => $utilizador->user_id, 'state' => 'aprovada']);
        Emprestimo::factory()->create(['reservation_id' => $levantada->reservation_id]);
        $this->deleteJson("/api/reservas/{$levantada->reservation_id}")->assertUnprocessable()->assertJsonValidationErrors('state');
    }

    public function test_there_is_no_put_or_patch(): void
    {
        Sanctum::actingAs(User::factory()->administrador()->create());
        $reserva = Reserva::factory()->create();

        $this->putJson("/api/reservas/{$reserva->reservation_id}", [])->assertStatus(405);
        $this->patchJson("/api/reservas/{$reserva->reservation_id}", [])->assertStatus(405);
    }
}

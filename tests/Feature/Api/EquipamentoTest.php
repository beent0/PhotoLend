<?php

namespace Tests\Feature\Api;

use App\Models\Categoria;
use App\Models\Equipamento;
use App\Models\Manutencao;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EquipamentoTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): void
    {
        Sanctum::actingAs(User::factory()->administrador()->create());
    }

    // ---- Read: any authenticated user ----

    public function test_guest_cannot_list_equipamentos(): void
    {
        $this->getJson('/api/equipamentos')->assertUnauthorized();
    }

    public function test_any_user_lists_equipamentos_with_categoria_sorted_by_brand_and_model(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $camaras = Categoria::factory()->create(['category_name' => 'Câmaras']);
        Equipamento::factory()->create(['category_id' => $camaras->category_id, 'brand' => 'Sony', 'model' => 'A7']);
        Equipamento::factory()->create(['category_id' => $camaras->category_id, 'brand' => 'Canon', 'model' => 'R5']);

        $this->getJson('/api/equipamentos')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.brand', 'Canon')
            ->assertJsonPath('data.0.categoria.category_name', 'Câmaras')
            ->assertJsonPath('data.1.brand', 'Sony');
    }

    public function test_list_is_paginated_with_per_page(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Equipamento::factory()->count(3)->create();

        $this->getJson('/api/equipamentos?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3);

        $this->getJson('/api/equipamentos?per_page=101')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    public function test_list_can_be_searched_by_brand_model_or_serial_number(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Equipamento::factory()->create(['brand' => 'Canon', 'model' => 'R5', 'serial_number' => 'AAA-1']);
        Equipamento::factory()->create(['brand' => 'Sony', 'model' => 'A7', 'serial_number' => 'BBB-2']);
        Equipamento::factory()->create(['brand' => 'Nikon', 'model' => 'Z6', 'serial_number' => 'CCC-3']);

        $this->getJson('/api/equipamentos?search=cano')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.brand', 'Canon');
        $this->getJson('/api/equipamentos?search=A7')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.brand', 'Sony');
        $this->getJson('/api/equipamentos?search=CCC')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.brand', 'Nikon');
    }

    public function test_list_can_be_filtered_by_categoria_and_state(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $lentes = Categoria::factory()->create();
        Equipamento::factory()->create(['category_id' => $lentes->category_id, 'state' => 'disponivel']);
        Equipamento::factory()->create(['category_id' => $lentes->category_id, 'state' => 'inativo']);
        Equipamento::factory()->create(['state' => 'disponivel']);

        $this->getJson("/api/equipamentos?category_id={$lentes->category_id}")->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/equipamentos?category_id={$lentes->category_id}&state=inativo")->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/equipamentos?state=voando')->assertUnprocessable()->assertJsonValidationErrors('state');
    }

    public function test_list_filtered_by_period_returns_only_available_equipment(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->travelTo('2026-12-01 09:00:00');
        $livre = Equipamento::factory()->create(['brand' => 'Livre']);
        $reservado = Equipamento::factory()->create(['brand' => 'Reservado']);
        $emManutencao = Equipamento::factory()->create(['brand' => 'Manutencao']);

        Reserva::factory()->create(['state' => 'aprovada', 'start_date' => '2026-12-10', 'end_date' => '2026-12-12'])
            ->equipamentos()->attach($reservado->equipment_id);
        Manutencao::factory()->create(['equipment_id' => $emManutencao->equipment_id, 'start_date' => '2026-12-09', 'end_date' => '2026-12-11']);

        $this->getJson('/api/equipamentos?inicio=2026-12-10&fim=2026-12-12')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.brand', 'Livre');
    }

    public function test_period_filter_needs_both_dates_and_end_after_start(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/equipamentos?inicio=2026-12-10')->assertUnprocessable()->assertJsonValidationErrors('fim');
        $this->getJson('/api/equipamentos?fim=2026-12-12')->assertUnprocessable()->assertJsonValidationErrors('inicio');
        $this->getJson('/api/equipamentos?inicio=2026-12-12&fim=2026-12-10')->assertUnprocessable()->assertJsonValidationErrors('fim');
    }

    public function test_utilizador_does_not_see_inactive_equipment_but_gestor_and_admin_do(): void
    {
        $ativo = Equipamento::factory()->create();
        $inativo = Equipamento::factory()->create(['state' => 'inativo']);

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/equipamentos')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/equipamentos/{$ativo->equipment_id}")->assertOk();
        $this->getJson("/api/equipamentos/{$inativo->equipment_id}")->assertNotFound();

        foreach (['gestor', 'administrador'] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role]));
            $this->getJson('/api/equipamentos')->assertOk()->assertJsonCount(2, 'data');
            $this->getJson("/api/equipamentos/{$inativo->equipment_id}")->assertOk()->assertJsonPath('data.state', 'inativo');
        }
    }

    public function test_any_user_sees_one_equipamento_with_categoria(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipamento = Equipamento::factory()->create(['brand' => 'Canon', 'model' => 'R5']);

        $this->getJson("/api/equipamentos/{$equipamento->equipment_id}")
            ->assertOk()
            ->assertJsonPath('data.equipment_id', $equipamento->equipment_id)
            ->assertJsonPath('data.brand', 'Canon')
            ->assertJsonPath('data.category_id', $equipamento->category_id)
            ->assertJsonPath('data.categoria.category_id', $equipamento->category_id);
    }

    public function test_unknown_equipamento_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/equipamentos/999')->assertNotFound();
    }

    // ---- Write: administrador only ----

    /**
     * @return array<string, array{string}>
     */
    public static function nonAdminRoles(): array
    {
        return ['utilizador' => ['utilizador'], 'gestor' => ['gestor']];
    }

    #[DataProvider('nonAdminRoles')]
    public function test_non_admins_cannot_write(string $role): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => $role]));
        $equipamento = Equipamento::factory()->create();
        $url = "/api/equipamentos/{$equipamento->equipment_id}";

        $this->postJson('/api/equipamentos', $this->validPayload())->assertForbidden();
        $this->putJson($url, ['brand' => 'Outra'])->assertForbidden();
        $this->patchJson($url, ['brand' => 'Outra'])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();

        $this->assertDatabaseCount('equipamentos', 1);
        $this->assertDatabaseMissing('equipamentos', ['brand' => 'Outra']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => Categoria::factory()->create()->category_id,
            'serial_number' => 'SN-0001',
            'brand' => 'Canon',
            'model' => 'R5',
            'description' => 'Corpo full frame.',
        ], $overrides);
    }

    public function test_admin_creates_equipamento_available_by_default(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/equipamentos', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('data.serial_number', 'SN-0001')
            ->assertJsonPath('data.state', 'disponivel')
            ->assertJsonPath('data.categoria.category_id', Equipamento::first()->category_id);

        $this->assertDatabaseHas('equipamentos', ['serial_number' => 'SN-0001', 'state' => 'disponivel']);
    }

    public function test_create_requires_the_main_fields(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/equipamentos', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'serial_number', 'brand', 'model']);
    }

    public function test_create_rejects_duplicate_serial_unknown_categoria_and_invalid_state(): void
    {
        $this->actingAsAdmin();
        Equipamento::factory()->create(['serial_number' => 'SN-0001']);

        $this->postJson('/api/equipamentos', $this->validPayload())->assertUnprocessable()->assertJsonValidationErrors('serial_number');
        $this->postJson('/api/equipamentos', $this->validPayload(['serial_number' => 'SN-2', 'category_id' => 999]))->assertUnprocessable()->assertJsonValidationErrors('category_id');

        // The admin only picks disponivel or inativo; emprestado and manutencao come from the loan and maintenance flows.
        foreach (['emprestado', 'manutencao', 'voando'] as $state) {
            $this->postJson('/api/equipamentos', $this->validPayload(['serial_number' => 'SN-3', 'state' => $state]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('state');
        }

        $this->assertDatabaseCount('equipamentos', 1);
    }

    public function test_admin_can_create_an_inactive_equipamento(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/equipamentos', $this->validPayload(['state' => 'inativo']))
            ->assertCreated()
            ->assertJsonPath('data.state', 'inativo');
    }

    public function test_admin_updates_equipamento(): void
    {
        $this->actingAsAdmin();
        $equipamento = Equipamento::factory()->create(['brand' => 'Canon']);
        $outra = Categoria::factory()->create();

        $this->putJson("/api/equipamentos/{$equipamento->equipment_id}", $this->validPayload([
            'category_id' => $outra->category_id,
            'brand' => 'Sony',
            'state' => 'inativo',
        ]))
            ->assertOk()
            ->assertJsonPath('data.brand', 'Sony')
            ->assertJsonPath('data.state', 'inativo')
            ->assertJsonPath('data.categoria.category_id', $outra->category_id);

        $this->assertDatabaseHas('equipamentos', ['equipment_id' => $equipamento->equipment_id, 'brand' => 'Sony', 'category_id' => $outra->category_id]);
    }

    public function test_update_can_keep_its_own_serial_number_and_patch_one_field(): void
    {
        $this->actingAsAdmin();
        $equipamento = Equipamento::factory()->create(['serial_number' => 'SN-0001']);
        $url = "/api/equipamentos/{$equipamento->equipment_id}";

        $this->patchJson($url, ['description' => 'Nova.'])->assertOk()->assertJsonPath('data.description', 'Nova.');
        $this->putJson($url, ['serial_number' => 'SN-0001'])->assertOk();
    }

    public function test_update_rejects_the_serial_number_of_another_equipamento(): void
    {
        $this->actingAsAdmin();
        Equipamento::factory()->create(['serial_number' => 'SN-0001']);
        $outro = Equipamento::factory()->create(['serial_number' => 'SN-0002']);

        $this->putJson("/api/equipamentos/{$outro->equipment_id}", ['serial_number' => 'SN-0001'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('serial_number');
    }

    public function test_state_cannot_change_while_on_loan_or_in_maintenance(): void
    {
        $this->actingAsAdmin();

        foreach (['emprestado', 'manutencao'] as $estadoAtual) {
            $equipamento = Equipamento::factory()->create(['state' => $estadoAtual]);
            $url = "/api/equipamentos/{$equipamento->equipment_id}";

            $this->patchJson($url, ['state' => 'inativo'])->assertUnprocessable()->assertJsonValidationErrors('state');
            $this->assertDatabaseHas('equipamentos', ['equipment_id' => $equipamento->equipment_id, 'state' => $estadoAtual]);

            // The other fields stay editable, and sending the current state untouched is not a change.
            $this->patchJson($url, ['brand' => 'Nova'])->assertOk();
        }
    }

    public function test_admin_deletes_equipamento_without_history(): void
    {
        $this->actingAsAdmin();
        $equipamento = Equipamento::factory()->create();

        $this->deleteJson("/api/equipamentos/{$equipamento->equipment_id}")->assertNoContent();

        $this->assertDatabaseMissing('equipamentos', ['equipment_id' => $equipamento->equipment_id]);
    }

    public function test_equipamento_with_reservations_or_maintenance_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $comReserva = Equipamento::factory()->create();
        $comManutencao = Equipamento::factory()->create();
        Reserva::factory()->create()->equipamentos()->attach($comReserva->equipment_id);
        Manutencao::factory()->create(['equipment_id' => $comManutencao->equipment_id]);

        foreach ([$comReserva, $comManutencao] as $equipamento) {
            $this->deleteJson("/api/equipamentos/{$equipamento->equipment_id}")
                ->assertConflict()
                ->assertJson(['message' => 'Não é possível apagar um equipamento com reservas ou manutenções.']);

            $this->assertDatabaseHas('equipamentos', ['equipment_id' => $equipamento->equipment_id]);
        }
    }
}

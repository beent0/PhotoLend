<?php

namespace Tests\Feature\Api;

use App\Models\Categoria;
use App\Models\Equipamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CategoriaTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): void
    {
        Sanctum::actingAs(User::factory()->administrador()->create());
    }

    // ---- Read: any authenticated user ----

    public function test_guest_cannot_list_categorias(): void
    {
        $this->getJson('/api/categorias')->assertUnauthorized();
    }

    public function test_any_user_lists_categorias_sorted_with_equipment_count(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $lentes = Categoria::factory()->create(['category_name' => 'Lentes']);
        Categoria::factory()->create(['category_name' => 'Câmaras']);
        Equipamento::factory()->count(2)->create(['category_id' => $lentes->category_id]);

        $this->getJson('/api/categorias')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.category_name', 'Câmaras')
            ->assertJsonPath('data.0.equipment_count', 0)
            ->assertJsonPath('data.1.category_name', 'Lentes')
            ->assertJsonPath('data.1.equipment_count', 2);
    }

    public function test_list_is_alphabetical_ignoring_accents(): void
    {
        Sanctum::actingAs(User::factory()->create());
        foreach (['Lentes', 'Áudio', 'iluminação', 'Câmaras'] as $name) {
            Categoria::factory()->create(['category_name' => $name]);
        }

        $names = $this->getJson('/api/categorias')->assertOk()->json('data.*.category_name');

        $this->assertSame(['Áudio', 'Câmaras', 'iluminação', 'Lentes'], $names);
    }

    public function test_list_can_be_searched_by_name(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Categoria::factory()->create(['category_name' => 'Iluminação']);
        Categoria::factory()->create(['category_name' => 'Áudio']);

        $this->getJson('/api/categorias?search=lumin')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category_name', 'Iluminação');
    }

    public function test_any_user_sees_one_categoria(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $categoria = Categoria::factory()->create(['category_name' => 'Áudio']);

        $this->getJson("/api/categorias/{$categoria->category_id}")
            ->assertOk()
            ->assertJsonPath('data.category_id', $categoria->category_id)
            ->assertJsonPath('data.category_name', 'Áudio')
            ->assertJsonPath('data.equipment_count', 0);
    }

    public function test_unknown_categoria_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/categorias/999')->assertNotFound();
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
        $categoria = Categoria::factory()->create();
        $url = "/api/categorias/{$categoria->category_id}";

        $this->postJson('/api/categorias', ['category_name' => 'Drones'])->assertForbidden();
        $this->putJson($url, ['category_name' => 'Drones'])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();

        $this->assertDatabaseCount('categorias', 1);
        $this->assertDatabaseMissing('categorias', ['category_name' => 'Drones']);
    }

    public function test_admin_creates_categoria(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/categorias', ['category_name' => 'Drones', 'description' => 'Drones com câmara.'])
            ->assertCreated()
            ->assertJsonPath('data.category_name', 'Drones')
            ->assertJsonPath('data.description', 'Drones com câmara.');

        $this->assertDatabaseHas('categorias', ['category_name' => 'Drones']);
    }

    public function test_create_requires_a_name(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/categorias', ['description' => 'Sem nome'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_name');
    }

    public function test_create_rejects_duplicate_and_too_long_names(): void
    {
        $this->actingAsAdmin();
        Categoria::factory()->create(['category_name' => 'Lentes']);

        $this->postJson('/api/categorias', ['category_name' => 'Lentes'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_name');

        $this->postJson('/api/categorias', ['category_name' => str_repeat('a', 101)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_name');

        $this->assertDatabaseCount('categorias', 1);
    }

    public function test_text_that_is_not_utf8_is_rejected_and_the_list_keeps_working(): void
    {
        $this->actingAsAdmin();
        $windows1252 = "Drones com c\xE2mara"; // "câmara" in Windows-1252, as a misconfigured client would send it

        // Form data, because invalid bytes cannot be written as JSON.
        $this->post('/api/categorias', ['category_name' => 'Drones', 'description' => $windows1252], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('description');

        $this->assertDatabaseMissing('categorias', ['category_name' => 'Drones']);
        $this->getJson('/api/categorias')->assertOk();
    }

    public function test_admin_updates_categoria(): void
    {
        $this->actingAsAdmin();
        $categoria = Categoria::factory()->create(['category_name' => 'Audio']);

        $this->putJson("/api/categorias/{$categoria->category_id}", ['category_name' => 'Áudio', 'description' => 'Som.'])
            ->assertOk()
            ->assertJsonPath('data.category_name', 'Áudio');

        $this->assertDatabaseHas('categorias', ['category_id' => $categoria->category_id, 'category_name' => 'Áudio', 'description' => 'Som.']);
    }

    public function test_update_can_keep_its_own_name_and_change_only_the_description(): void
    {
        $this->actingAsAdmin();
        $categoria = Categoria::factory()->create(['category_name' => 'Lentes']);

        $this->patchJson("/api/categorias/{$categoria->category_id}", ['description' => 'Objetivas.'])
            ->assertOk()
            ->assertJsonPath('data.category_name', 'Lentes')
            ->assertJsonPath('data.description', 'Objetivas.');

        $this->putJson("/api/categorias/{$categoria->category_id}", ['category_name' => 'Lentes'])->assertOk();
    }

    public function test_update_rejects_the_name_of_another_categoria(): void
    {
        $this->actingAsAdmin();
        Categoria::factory()->create(['category_name' => 'Lentes']);
        $audio = Categoria::factory()->create(['category_name' => 'Áudio']);

        $this->putJson("/api/categorias/{$audio->category_id}", ['category_name' => 'Lentes'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_name');
    }

    public function test_admin_deletes_empty_categoria(): void
    {
        $this->actingAsAdmin();
        $categoria = Categoria::factory()->create();

        $this->deleteJson("/api/categorias/{$categoria->category_id}")->assertNoContent();

        $this->assertDatabaseMissing('categorias', ['category_id' => $categoria->category_id]);
    }

    public function test_categoria_with_equipment_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $categoria = Categoria::factory()->create();
        $equipamento = Equipamento::factory()->create(['category_id' => $categoria->category_id]);

        $this->deleteJson("/api/categorias/{$categoria->category_id}")
            ->assertConflict()
            ->assertJson(['message' => 'Não é possível apagar uma categoria com equipamento associado.']);

        // Nothing was deleted, not even by the cascading foreign key.
        $this->assertDatabaseHas('categorias', ['category_id' => $categoria->category_id]);
        $this->assertDatabaseHas('equipamentos', ['equipment_id' => $equipamento->equipment_id]);
    }
}

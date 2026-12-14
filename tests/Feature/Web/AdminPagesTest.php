<?php

namespace Tests\Feature\Web;

use App\Enums\Role;
use App\Models\Categoria;
use App\Models\Equipamento;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Administrador pages: categories (#37), equipment (#38) and users (#39).
 */
class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->administrador()->create();
    }

    public function test_gestor_cannot_use_the_admin_actions(): void
    {
        $gestor = User::factory()->gestor()->create();
        $categoria = Categoria::factory()->create();

        $this->actingAs($gestor)->post(route('admin.categorias.store'), ['category_name' => 'Drones'])->assertForbidden();
        $this->actingAs($gestor)->delete(route('admin.categorias.destroy', $categoria))->assertForbidden();
        $this->actingAs($gestor)->patch(route('admin.utilizadores.update', $gestor), ['role' => 'administrador'])->assertForbidden();

        $this->assertSame(Role::Gestor, $gestor->fresh()->role);
        $this->assertNotNull($categoria->fresh());
    }

    // #37

    public function test_admin_creates_edits_and_deletes_a_category(): void
    {
        $this->actingAs($this->admin)->get(route('admin.categorias.create'))->assertOk();
        $this->actingAs($this->admin)->post(route('admin.categorias.store'), ['category_name' => 'Drones', 'description' => 'Com câmara.'])
            ->assertRedirect(route('admin.categorias.index'));

        $categoria = Categoria::where('category_name', 'Drones')->sole();

        $this->actingAs($this->admin)->get(route('admin.categorias.edit', $categoria))->assertOk()->assertSee('Com câmara.');
        $this->actingAs($this->admin)->put(route('admin.categorias.update', $categoria), ['category_name' => 'Drones e gimbals', 'description' => ''])
            ->assertRedirect(route('admin.categorias.index'));
        $this->assertSame('Drones e gimbals', $categoria->fresh()->category_name);
        $this->assertNull($categoria->fresh()->description);

        $this->actingAs($this->admin)->delete(route('admin.categorias.destroy', $categoria))->assertSessionHas('success');
        $this->assertNull(Categoria::find($categoria->category_id));
    }

    public function test_category_names_are_unique_and_keeping_the_same_name_is_fine(): void
    {
        Categoria::factory()->create(['category_name' => 'Lentes']);
        $audio = Categoria::factory()->create(['category_name' => 'Áudio']);

        $this->actingAs($this->admin)->post(route('admin.categorias.store'), ['category_name' => 'Lentes'])
            ->assertSessionHasErrors(['category_name' => 'Já existe uma categoria com este nome.']);

        $this->actingAs($this->admin)->put(route('admin.categorias.update', $audio), ['category_name' => 'Áudio', 'description' => 'Som'])
            ->assertSessionHasNoErrors();
    }

    public function test_category_with_equipment_is_not_deleted(): void
    {
        $categoria = Categoria::factory()->create();
        Equipamento::factory()->create(['category_id' => $categoria->category_id]);

        $this->actingAs($this->admin)->delete(route('admin.categorias.destroy', $categoria))
            ->assertSessionHas('error', 'Não é possível apagar uma categoria com equipamentos.');

        $this->assertNotNull($categoria->fresh());
    }

    // #38

    public function test_admin_creates_and_edits_equipment(): void
    {
        $categoria = Categoria::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.equipamentos.create'))->assertOk();
        $this->actingAs($this->admin)->post(route('admin.equipamentos.store'), [
            'category_id' => $categoria->category_id,
            'brand' => 'DJI',
            'model' => 'Mini 4 Pro',
            'serial_number' => 'SN-DJI-0001',
            'state' => 'disponivel',
        ])->assertRedirect(route('catalogo.index'));

        $equipamento = Equipamento::where('serial_number', 'SN-DJI-0001')->sole();

        $this->actingAs($this->admin)->get(route('admin.equipamentos.edit', $equipamento))->assertOk();
        $this->actingAs($this->admin)->put(route('admin.equipamentos.update', $equipamento), [
            'category_id' => $categoria->category_id,
            'brand' => 'DJI',
            'model' => 'Mini 4 Pro',
            'serial_number' => 'SN-DJI-0001',
            'state' => 'inativo',
        ])->assertSessionHasNoErrors();

        $this->assertSame('inativo', $equipamento->fresh()->state);
    }

    public function test_equipment_validation_and_unique_serial_number(): void
    {
        $existente = Equipamento::factory()->create(['serial_number' => 'SN-0001']);

        $this->actingAs($this->admin)->post(route('admin.equipamentos.store'), [
            'category_id' => $existente->category_id,
            'brand' => '',
            'model' => 'X',
            'serial_number' => 'SN-0001',
            'state' => 'emprestado',
        ])->assertSessionHasErrors([
            'brand' => 'O campo marca é obrigatório.',
            'serial_number' => 'Já existe um equipamento com este número de série.',
            'state' => 'O valor escolhido para estado não é válido.',
        ]);
    }

    public function test_state_of_lent_equipment_cannot_be_changed_but_other_fields_can(): void
    {
        $equipamento = Equipamento::factory()->create(['state' => 'emprestado', 'brand' => 'Canon']);
        $dados = [
            'category_id' => $equipamento->category_id,
            'brand' => 'Canon EU',
            'model' => $equipamento->model,
            'serial_number' => $equipamento->serial_number,
        ];

        $this->actingAs($this->admin)->put(route('admin.equipamentos.update', $equipamento), [...$dados, 'state' => 'inativo'])
            ->assertSessionHasErrors('state');
        $this->assertSame('emprestado', $equipamento->fresh()->state);

        // The form does not send the state while it is locked
        $this->actingAs($this->admin)->put(route('admin.equipamentos.update', $equipamento), $dados)
            ->assertSessionHasNoErrors();
        $this->assertSame('Canon EU', $equipamento->fresh()->brand);
        $this->assertSame('emprestado', $equipamento->fresh()->state);
    }

    public function test_equipment_with_history_is_not_deleted(): void
    {
        $equipamento = Equipamento::factory()->create();
        $reserva = Reserva::factory()->create();
        $reserva->equipamentos()->attach($equipamento->equipment_id);
        $novo = Equipamento::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.equipamentos.destroy', $equipamento))->assertSessionHas('error');
        $this->actingAs($this->admin)->delete(route('admin.equipamentos.destroy', $novo))->assertSessionHas('success');

        $this->assertNotNull($equipamento->fresh());
        $this->assertNull(Equipamento::find($novo->equipment_id));
    }

    public function test_admin_manages_equipment_from_the_catalogue(): void
    {
        $equipamento = Equipamento::factory()->create(['model' => 'Gerir-01']);
        Equipamento::factory()->create(['model' => 'Inativo-01', 'state' => 'inativo']);

        // No separate list: the catalogue has "Novo equipamento", and "Editar" and "Apagar" on each card
        $this->assertFalse(Route::has('admin.equipamentos.index'));
        $this->actingAs($this->admin)->get('/admin/equipamentos')->assertRedirect(route('catalogo.index'));

        $this->actingAs($this->admin)->get(route('catalogo.index'))
            ->assertOk()
            ->assertSee(route('admin.equipamentos.create'))
            ->assertSee(route('admin.equipamentos.edit', $equipamento))
            ->assertSee(route('admin.equipamentos.destroy', $equipamento))
            ->assertSee("Apagar {$equipamento->brand} Gerir-01", false)
            ->assertSee('Inativo-01');

        $this->actingAs($this->admin)->get(route('catalogo.show', $equipamento))
            ->assertSee(route('admin.equipamentos.edit', $equipamento));

        // Deleting goes back to the catalogue
        $this->actingAs($this->admin)->from(route('catalogo.index'))
            ->delete(route('admin.equipamentos.destroy', $equipamento))
            ->assertRedirect(route('catalogo.index'));
    }

    #[DataProvider('quemNaoGere')]
    public function test_only_the_admin_sees_edit_and_delete_in_the_catalogue(string $papel): void
    {
        $equipamento = Equipamento::factory()->create();
        $user = $papel === 'gestor' ? User::factory()->gestor()->create() : User::factory()->create();

        $this->actingAs($user)->get(route('catalogo.index'))
            ->assertOk()
            ->assertDontSee(route('admin.equipamentos.create'))
            ->assertDontSee(route('admin.equipamentos.edit', $equipamento))
            ->assertDontSee(route('admin.equipamentos.destroy', $equipamento));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function quemNaoGere(): array
    {
        return ['utilizador' => ['utilizador'], 'gestor' => ['gestor']];
    }

    // #39

    public function test_admin_changes_a_role(): void
    {
        $user = User::factory()->create(['username' => 'rui_costa']);

        $this->actingAs($this->admin)->get(route('admin.utilizadores.index'))->assertOk()->assertSee('rui_costa');

        $this->actingAs($this->admin)->patch(route('admin.utilizadores.update', $user), ['role' => 'gestor'])
            ->assertSessionHas('success', 'O papel de rui_costa passou a Gestor.');

        $this->assertSame(Role::Gestor, $user->fresh()->role);
    }

    public function test_admin_cannot_demote_themselves_or_send_an_invalid_role(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.utilizadores.update', $this->admin), ['role' => 'utilizador'])
            ->assertSessionHasErrors(['role' => 'Não pode retirar o papel de administrador à sua própria conta.']);
        $this->actingAs($this->admin)->patch(route('admin.utilizadores.update', $user), ['role' => 'chefe'])
            ->assertSessionHasErrors('role');
        $this->actingAs($this->admin)->patch(route('admin.utilizadores.update', $user), [])
            ->assertSessionHasErrors('role');

        $this->assertSame(Role::Administrador, $this->admin->fresh()->role);
        $this->assertSame(Role::Utilizador, $user->fresh()->role);
    }

    public function test_only_the_role_changes_on_the_users_page(): void
    {
        $user = User::factory()->create(['username' => 'original']);

        $this->actingAs($this->admin)->patch(route('admin.utilizadores.update', $user), ['role' => 'gestor', 'username' => 'trocado']);

        $this->assertSame('original', $user->fresh()->username);
    }

    public function test_users_can_be_filtered_by_role(): void
    {
        User::factory()->gestor()->create(['username' => 'um_gestor']);
        User::factory()->create(['username' => 'um_utilizador']);

        $this->actingAs($this->admin)->get(route('admin.utilizadores.index', ['papel' => 'gestor']))
            ->assertSee('um_gestor')->assertDontSee('um_utilizador');
    }

    public function test_user_list_filters_live_without_a_button(): void
    {
        User::factory()->gestor()->create(['username' => 'gestora_viva']);
        $this->actingAs($this->admin)
            ->get(route('admin.utilizadores.index', ['papel' => 'gestor']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('gestora_viva')
            ->assertDontSee('<html', false);
        $this->actingAs($this->admin)->get(route('admin.utilizadores.index'))
            ->assertSee('Limpar o papel');
    }

    public function test_gestao_reservations_search_live_and_keep_the_tabs(): void
    {
        $ana = User::factory()->create(['username' => 'ana_ao_vivo']);
        Reserva::factory()->create(['user_id' => $ana->user_id, 'state' => 'pendente']);

        $this->actingAs($this->admin)
            ->get(route('gestao.reservas.index', ['estado' => 'pendente', 'search' => 'ana_ao']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('ana_ao_vivo')
            // The state tabs come with the results and keep the search
            ->assertSee(e(route('gestao.reservas.index', ['estado' => 'todas', 'search' => 'ana_ao'])), false)
            ->assertDontSee('<html', false);
    }
}

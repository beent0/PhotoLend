<?php

namespace Tests\Feature\Api;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private function actingAsAdmin(): User
    {
        return $this->admin = Sanctum::actingAs(User::factory()->administrador()->create(['username' => 'admin']));
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'username' => 'ana_silva',
            'email' => 'ana@example.com',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
        ], $overrides);
    }

    // ---- Access: administrador only ----

    public function test_guest_cannot_access_users(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function everyEndpoint(): array
    {
        return [
            'index' => ['get', '/api/users'],
            'show' => ['get', '/api/users/{id}'],
            'store' => ['post', '/api/users'],
            'update' => ['patch', '/api/users/{id}'],
            'destroy' => ['delete', '/api/users/{id}'],
        ];
    }

    #[DataProvider('everyEndpoint')]
    public function test_utilizador_and_gestor_are_forbidden(string $method, string $url): void
    {
        $target = User::factory()->create();
        $url = str_replace('{id}', (string) $target->user_id, $url);

        foreach ([User::factory()->create(), User::factory()->gestor()->create()] as $user) {
            Sanctum::actingAs($user);
            $this->json($method, $url, $this->validPayload())->assertForbidden();
        }

        $this->assertDatabaseHas('users', ['user_id' => $target->user_id, 'role' => 'utilizador']);
        $this->assertDatabaseMissing('users', ['username' => 'ana_silva']);
    }

    // ---- Read ----

    public function test_admin_lists_users_sorted_by_username_without_secrets(): void
    {
        $this->actingAsAdmin();
        User::factory()->create(['username' => 'zeca']);
        User::factory()->gestor()->create(['username' => 'bruno']);

        $response = $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.username', 'admin')
            ->assertJsonPath('data.1.username', 'bruno')
            ->assertJsonPath('data.1.role', 'gestor')
            ->assertJsonPath('data.2.username', 'zeca')
            ->assertJsonPath('meta.total', 3);

        $this->assertArrayNotHasKey('password', $response->json('data.0'));
        $this->assertArrayNotHasKey('remember_token', $response->json('data.0'));
    }

    public function test_list_is_paginated(): void
    {
        $this->actingAsAdmin();
        User::factory()->count(20)->create();

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 21)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson('/api/users?per_page=5&page=5')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_list_can_be_searched_by_username_or_email(): void
    {
        $this->actingAsAdmin();
        User::factory()->create(['username' => 'maria', 'email' => 'maria@uac.pt']);
        User::factory()->create(['username' => 'joao', 'email' => 'jb@uac.pt']);
        User::factory()->create(['username' => 'rui', 'email' => 'rui@gmail.com']);

        $this->assertSame(['joao', 'maria'], $this->getJson('/api/users?search=uac.pt')->json('data.*.username'));
        $this->assertSame(['rui'], $this->getJson('/api/users?search=ru')->json('data.*.username'));
    }

    public function test_list_can_be_filtered_by_role(): void
    {
        $this->actingAsAdmin();
        User::factory()->gestor()->create(['username' => 'gestor1']);
        User::factory()->count(2)->create();

        $this->getJson('/api/users?role=gestor')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.username', 'gestor1');

        // Search and role combine (AND), the search's OR stays inside its group.
        $this->getJson('/api/users?role=gestor&search=admin')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_invalid_list_filters_are_rejected(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/users?role=chefe')->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->getJson('/api/users?per_page=1000')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    public function test_admin_sees_one_user(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->gestor()->create(['username' => 'gestor1']);

        $this->getJson("/api/users/{$user->user_id}")
            ->assertOk()
            ->assertJsonPath('data.user_id', $user->user_id)
            ->assertJsonPath('data.username', 'gestor1')
            ->assertJsonPath('data.role', 'gestor');
    }

    public function test_unknown_user_returns_404(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/users/999')->assertNotFound();
    }

    // ---- Create ----

    public function test_admin_creates_user_with_default_role_and_hashed_password(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/users', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('data.username', 'ana_silva')
            ->assertJsonPath('data.email', 'ana@example.com')
            ->assertJsonPath('data.role', 'utilizador')
            ->assertJsonMissingPath('data.password');

        $user = User::where('username', 'ana_silva')->firstOrFail();
        $this->assertTrue(Hash::check('segredo123', $user->password));
        $this->assertNotSame('segredo123', $user->password);
    }

    public function test_admin_creates_user_with_a_role_and_the_new_user_can_log_in(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/users', $this->validPayload(['role' => 'gestor']))
            ->assertCreated()
            ->assertJsonPath('data.role', 'gestor');

        $this->postJson('/api/login', ['login' => 'ana_silva', 'password' => 'segredo123'])
            ->assertOk()
            ->assertJsonPath('user.role', 'gestor');
    }

    public function test_email_is_stored_lowercased_and_unique_ignoring_case(): void
    {
        $this->actingAsAdmin();
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/users', $this->validPayload(['email' => '  ANA@Example.com ']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->postJson('/api/users', $this->validPayload(['email' => 'Rita@Example.COM']))
            ->assertCreated()
            ->assertJsonPath('data.email', 'rita@example.com');
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidUsers(): array
    {
        return [
            'missing username' => [['username' => ''], 'username'],
            'username too short' => [['username' => 'ab'], 'username'],
            'username too long' => [['username' => str_repeat('a', 51)], 'username'],
            'username with @' => [['username' => 'ana@x'], 'username'],
            'username with space' => [['username' => 'ana silva'], 'username'],
            'username with accent' => [['username' => 'joão'], 'username'],
            'username taken' => [['username' => 'admin'], 'username'],
            'missing email' => [['email' => ''], 'email'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'email taken' => [['email' => 'taken@example.com'], 'email'],
            'email not UTF-8' => [['email' => "jo\xE3o@example.com"], 'email'],
            'missing password' => [['password' => '', 'password_confirmation' => ''], 'password'],
            'password too short' => [['password' => 'curta', 'password_confirmation' => 'curta'], 'password'],
            'password not confirmed' => [['password_confirmation' => 'outra12345'], 'password'],
            'unknown role' => [['role' => 'chefe'], 'role'],
        ];
    }

    #[DataProvider('invalidUsers')]
    public function test_invalid_user_is_rejected(array $overrides, string $field): void
    {
        $this->actingAsAdmin();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/users', $this->validPayload($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertSame(2, User::count());
    }

    // ---- Update ----

    public function test_admin_changes_a_users_role(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create();

        $this->patchJson("/api/users/{$user->user_id}", ['role' => 'gestor'])
            ->assertOk()
            ->assertJsonPath('data.role', 'gestor');

        $this->assertSame(Role::Gestor, $user->refresh()->role);
    }

    public function test_patch_changes_only_the_fields_sent(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create(['username' => 'ana', 'email' => 'ana@example.com']);
        $oldPassword = $user->password;

        $this->patchJson("/api/users/{$user->user_id}", ['email' => 'nova@example.com'])
            ->assertOk()
            ->assertJsonPath('data.username', 'ana')
            ->assertJsonPath('data.email', 'nova@example.com');

        $user->refresh();
        $this->assertSame('ana', $user->username);
        $this->assertSame(Role::Utilizador, $user->role);
        $this->assertSame($oldPassword, $user->password);
    }

    public function test_user_may_keep_its_own_username_and_email(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create(['username' => 'ana', 'email' => 'ana@example.com']);

        $this->putJson("/api/users/{$user->user_id}", ['username' => 'ana', 'email' => 'ana@example.com'])
            ->assertOk();
    }

    public function test_update_rejects_taken_username_and_invalid_values(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create(['username' => 'ana']);

        $this->patchJson("/api/users/{$user->user_id}", ['username' => 'admin'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('username');
        $this->patchJson("/api/users/{$user->user_id}", ['role' => null])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
        $this->patchJson("/api/users/{$user->user_id}", ['password' => 'outra12345'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertSame('ana', $user->refresh()->username);
    }

    public function test_admin_resets_a_users_password(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create();

        $this->patchJson("/api/users/{$user->user_id}", ['password' => 'nova-pass-1', 'password_confirmation' => 'nova-pass-1'])
            ->assertOk();

        $this->assertTrue(Hash::check('nova-pass-1', $user->refresh()->password));
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $admin = $this->actingAsAdmin();

        $this->patchJson("/api/users/{$admin->user_id}", ['role' => 'utilizador'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertSame(Role::Administrador, $admin->refresh()->role);
    }

    public function test_admin_can_edit_their_own_account_keeping_the_role(): void
    {
        $admin = $this->actingAsAdmin();

        $this->patchJson("/api/users/{$admin->user_id}", ['email' => 'novo@example.com', 'role' => 'administrador'])
            ->assertOk()
            ->assertJsonPath('data.email', 'novo@example.com')
            ->assertJsonPath('data.role', 'administrador');
    }

    public function test_admin_can_demote_another_admin(): void
    {
        $this->actingAsAdmin();
        $other = User::factory()->administrador()->create();

        $this->patchJson("/api/users/{$other->user_id}", ['role' => 'gestor'])
            ->assertOk()
            ->assertJsonPath('data.role', 'gestor');
    }

    // ---- Tokens: real Bearer tokens, because Sanctum::actingAs has no stored token ----

    public function test_password_change_revokes_the_users_tokens(): void
    {
        $adminToken = User::factory()->administrador()->create()->createToken('admin')->plainTextToken;
        $user = User::factory()->create();
        $user->createToken('telemovel');
        $user->createToken('portatil');

        $this->withToken($adminToken)
            ->patchJson("/api/users/{$user->user_id}", ['password' => 'nova-pass-1', 'password_confirmation' => 'nova-pass-1'])
            ->assertOk();

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_other_changes_keep_the_users_tokens(): void
    {
        $adminToken = User::factory()->administrador()->create()->createToken('admin')->plainTextToken;
        $user = User::factory()->create();
        $user->createToken('telemovel');

        $this->withToken($adminToken)
            ->patchJson("/api/users/{$user->user_id}", ['role' => 'gestor'])
            ->assertOk();

        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_admin_changing_own_password_keeps_only_the_current_token(): void
    {
        $admin = User::factory()->administrador()->create();
        $current = $admin->createToken('este');
        $admin->createToken('outro');

        $this->withToken($current->plainTextToken)
            ->patchJson("/api/users/{$admin->user_id}", ['password' => 'nova-pass-1', 'password_confirmation' => 'nova-pass-1'])
            ->assertOk();

        $this->assertSame([$current->accessToken->getKey()], $admin->tokens()->pluck('id')->all());
    }

    // ---- Delete ----

    public function test_deleting_a_user_deletes_their_tokens(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create();
        $user->createToken('telemovel');

        $this->deleteJson("/api/users/{$user->user_id}")->assertNoContent();

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->user_id]);
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $admin = $this->actingAsAdmin();

        $this->deleteJson("/api/users/{$admin->user_id}")
            ->assertConflict()
            ->assertJsonPath('message', 'Não pode apagar a sua própria conta.');

        $this->assertModelExists($admin);
    }

    /**
     * Raw inserts: the Reserva/Emprestimo models and factories are not written yet.
     */
    private function createReserva(User $owner): int
    {
        return DB::table('reservas')->insertGetId([
            'user_id' => $owner->user_id,
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(2),
            'state' => 'aprovada',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_user_with_reservations_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create();
        $this->createReserva($user);

        $this->deleteJson("/api/users/{$user->user_id}")
            ->assertConflict()
            ->assertJsonPath('message', 'Não é possível apagar um utilizador com reservas ou empréstimos registados.');

        $this->assertModelExists($user);
        $this->assertDatabaseCount('reservas', 1);
    }

    public function test_gestor_who_registered_loans_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $gestor = User::factory()->gestor()->create();
        DB::table('emprestimos')->insert([
            'reservation_id' => $this->createReserva(User::factory()->create()),
            'manager_id' => $gestor->user_id,
            'picked_up_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deleteJson("/api/users/{$gestor->user_id}")->assertConflict();

        $this->assertModelExists($gestor);
        $this->assertDatabaseCount('emprestimos', 1);
    }

    public function test_admin_deletes_a_user(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create();

        $this->deleteJson("/api/users/{$user->user_id}")->assertNoContent();

        $this->assertModelMissing($user);
    }
}

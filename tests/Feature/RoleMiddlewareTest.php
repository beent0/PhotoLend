<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use ValueError;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Test-only routes: no real route uses roles yet.
        Route::middleware(['api', 'auth:sanctum', 'role:administrador'])
            ->get('/api/_test/admin', fn () => response()->json(['ok' => true]));

        Route::middleware(['api', 'auth:sanctum', 'role:gestor,administrador'])
            ->get('/api/_test/gestao', fn () => response()->json(['ok' => true]));

        Route::middleware(['api', 'role:gestor'])
            ->get('/api/_test/role-only', fn () => response()->json(['ok' => true]));

        Route::middleware(['api', 'auth:sanctum', 'role:gesto'])
            ->get('/api/_test/typo', fn () => response()->json(['ok' => true]));

        Route::middleware(['web', 'auth', 'role:administrador'])
            ->get('/_test/web-admin', fn () => 'ok');
    }

    public function test_admin_can_access_admin_route(): void
    {
        Sanctum::actingAs(User::factory()->administrador()->create());

        $this->getJson('/api/_test/admin')->assertOk()->assertJson(['ok' => true]);
    }

    public function test_other_roles_get_403_on_admin_route(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());

        $this->getJson('/api/_test/admin')
            ->assertForbidden()
            ->assertJson(['message' => 'Não tem permissão para aceder a este recurso.']);
    }

    public function test_route_with_several_roles_accepts_any_of_them(): void
    {
        Sanctum::actingAs(User::factory()->gestor()->create());
        $this->getJson('/api/_test/gestao')->assertOk();

        Sanctum::actingAs(User::factory()->administrador()->create());
        $this->getJson('/api/_test/gestao')->assertOk();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/_test/gestao')->assertForbidden();
    }

    public function test_guest_gets_401_even_without_auth_middleware(): void
    {
        $this->getJson('/api/_test/role-only')->assertUnauthorized();
    }

    public function test_unknown_role_in_route_fails_loudly(): void
    {
        Sanctum::actingAs(User::factory()->administrador()->create());

        $this->withoutExceptionHandling();
        $this->expectException(ValueError::class);

        $this->getJson('/api/_test/typo');
    }

    public function test_middleware_works_on_web_routes(): void
    {
        $this->actingAs(User::factory()->create())->get('/_test/web-admin')->assertForbidden();

        $this->actingAs(User::factory()->administrador()->create())->get('/_test/web-admin')->assertOk();
    }
}

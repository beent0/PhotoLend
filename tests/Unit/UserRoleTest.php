<?php

namespace Tests\Unit;

use App\Enums\Role;
use App\Models\User;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    public function test_new_users_are_utilizador_by_default(): void
    {
        $user = User::factory()->make();

        $this->assertSame(Role::Utilizador, $user->role);
        $this->assertFalse($user->isGestor());
        $this->assertFalse($user->isAdmin());
    }

    public function test_gestor_helpers(): void
    {
        $user = User::factory()->gestor()->make();

        $this->assertTrue($user->isGestor());
        $this->assertFalse($user->isAdmin());
    }

    public function test_administrador_helpers(): void
    {
        $user = User::factory()->administrador()->make();

        $this->assertTrue($user->isAdmin());
        $this->assertFalse($user->isGestor());
    }

    public function test_has_role_accepts_several_roles(): void
    {
        $gestor = User::factory()->gestor()->make();

        $this->assertTrue($gestor->hasRole(Role::Gestor, Role::Administrador));
        $this->assertFalse($gestor->hasRole(Role::Administrador));
    }

    public function test_role_is_cast_from_the_database_string(): void
    {
        $user = new User;
        $user->setRawAttributes(['role' => 'administrador']);

        $this->assertSame(Role::Administrador, $user->role);
    }
}

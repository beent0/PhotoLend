<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_is_found_by_user_id(): void
    {
        $user = User::factory()->create();

        $this->assertSame('user_id', $user->getKeyName());
        $this->assertTrue(User::find($user->user_id)->is($user));
    }

    public function test_password_is_stored_hashed(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $stored = $user->fresh()->getAuthPassword();

        $this->assertNotSame('secret-pass', $stored);
        $this->assertTrue(Hash::check('secret-pass', $stored));
    }

    public function test_new_user_defaults_to_utilizador(): void
    {
        $data = ['username' => 'ana', 'email' => 'ana@example.com', 'password' => 'secret-pass'];

        $this->assertSame(Role::Utilizador, (new User($data))->role);
        $this->assertSame(Role::Utilizador, User::create($data)->fresh()->role);
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = User::create([
            'username' => 'ana',
            'email' => 'ana@example.com',
            'password' => 'secret-pass',
            'role' => 'administrador',
        ]);

        $this->assertSame(Role::Utilizador, $user->fresh()->role);
    }
}

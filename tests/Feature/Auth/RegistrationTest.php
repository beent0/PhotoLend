<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'username' => 'test_user',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('username', 'test_user')->firstOrFail();
        $this->assertSame(Role::Utilizador, $user->role);
        $this->assertNotSame('password', $user->password); // stored hashed (RNF08)
    }

    public function test_registration_ignores_a_role_sent_in_the_form(): void
    {
        $this->post('/register', [
            'username' => 'sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => Role::Administrador->value,
        ]);

        $this->assertSame(Role::Utilizador, User::where('username', 'sneaky')->firstOrFail()->role);
    }

    public function test_email_is_stored_lowercased(): void
    {
        $this->post('/register', [
            'username' => 'ana',
            'email' => 'Ana@Example.COM',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertDatabaseHas('users', ['username' => 'ana', 'email' => 'ana@example.com']);
    }

    public function test_username_cannot_contain_at_sign(): void
    {
        $response = $this->post('/register', [
            'username' => 'ana@x',
            'email' => 'ana@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_username_and_email_must_be_unique(): void
    {
        User::factory()->create(['username' => 'ana', 'email' => 'ana@example.com']);

        $response = $this->post('/register', [
            'username' => 'ana',
            'email' => 'ana@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors(['username', 'email']);
        $this->assertGuest();
    }
}

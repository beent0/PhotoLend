<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'username' => 'test_user',
                'email' => 'Test@Example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('test_user', $user->username);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'username' => $user->username,
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_username_already_taken_by_someone_else_is_rejected(): void
    {
        User::factory()->create(['username' => 'ana']);
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'username' => 'ana',
                'email' => $user->email,
            ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_role_cannot_be_changed_from_the_profile(): void
    {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->patch('/profile', [
                'username' => $user->username,
                'email' => $user->email,
                'role' => 'administrador',
            ]);

        $this->assertFalse($user->refresh()->isAdmin());
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();
        $user->createToken('api');

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_user_with_reservations_cannot_delete_their_account(): void
    {
        $user = User::factory()->create();

        DB::table('reservas')->insert([
            'user_id' => $user->user_id,
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(3),
            'state' => 'pendente',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', ['password' => 'password']);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh());
    }

    public function test_administrador_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->administrador()->create();

        $response = $this
            ->actingAs($admin)
            ->from('/profile')
            ->delete('/profile', ['password' => 'password']);

        $response->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh());
    }
}

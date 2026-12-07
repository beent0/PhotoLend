<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_email_returns_token(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/login', ['login' => 'ana@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['user_id', 'username', 'email', 'role']])
            ->assertJsonPath('user.user_id', $user->user_id)
            ->assertJsonMissingPath('user.password');

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_with_username_returns_token(): void
    {
        User::factory()->create(['username' => 'ana']);

        $this->postJson('/api/login', ['login' => 'ana', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.username', 'ana');
    }

    public function test_login_with_wrong_password_fails(): void
    {
        User::factory()->create(['username' => 'ana']);

        $this->postJson('/api/login', ['login' => 'ana', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('login');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_requires_fields(): void
    {
        $this->postJson('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['login', 'password']);
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        User::factory()->create(['username' => 'ana']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['login' => 'ana', 'password' => 'wrong'])->assertUnprocessable();
        }

        $this->postJson('/api/login', ['login' => 'ana', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_me_returns_authenticated_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.user_id', $user->user_id);
    }

    public function test_bearer_token_from_login_authenticates_requests(): void
    {
        User::factory()->create(['username' => 'ana']);

        $token = $this->postJson('/api/login', ['login' => 'ana', 'password' => 'password'])->json('token');

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.username', 'ana');
    }

    public function test_logout_revokes_current_token(): void
    {
        User::factory()->create(['username' => 'ana']);
        $token = $this->postJson('/api/login', ['login' => 'ana', 'password' => 'password'])->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_api_routes_are_rate_limited_to_60_per_minute(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/me')->assertHeader('X-RateLimit-Limit', '60');
    }

    public function test_logout_only_revokes_the_token_used(): void
    {
        User::factory()->create(['username' => 'ana']);
        $credentials = ['login' => 'ana', 'password' => 'password'];

        $postman = $this->postJson('/api/login', $credentials + ['device_name' => 'postman'])->json('token');
        $telemovel = $this->postJson('/api/login', $credentials + ['device_name' => 'telemovel'])->json('token');

        $this->withToken($postman)->postJson('/api/logout')->assertNoContent();

        // The token id is the part before the "|".
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => (int) strtok($postman, '|')]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => (int) strtok($telemovel, '|'), 'name' => 'telemovel']);
    }

    public function test_login_throttle_is_per_account_not_per_ip(): void
    {
        User::factory()->create(['username' => 'ana']);
        User::factory()->create(['username' => 'rui']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['login' => 'ana', 'password' => 'wrong'])->assertUnprocessable();
        }

        // Same account: blocked, also with different capitalisation.
        $this->postJson('/api/login', ['login' => 'ana', 'password' => 'password'])->assertTooManyRequests();
        $this->postJson('/api/login', ['login' => 'Ana', 'password' => 'password'])->assertTooManyRequests();

        // Another account from the same IP is not affected.
        $this->postJson('/api/login', ['login' => 'rui', 'password' => 'password'])->assertOk();
    }

    public function test_request_61_in_a_minute_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        for ($i = 1; $i <= 60; $i++) {
            $this->getJson('/api/me')->assertOk();
        }

        $this->getJson('/api/me')
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }

    public function test_invalid_tokens_are_rejected(): void
    {
        $user = User::factory()->create();
        $realId = $user->createToken('real')->accessToken->id;

        $this->withToken('abc123')->getJson('/api/me')->assertUnauthorized();               // not id|secret
        $this->withToken("{$realId}|segredoerrado")->getJson('/api/me')->assertUnauthorized(); // real id, wrong secret
        $this->withToken('999|qualquercoisa')->getJson('/api/me')->assertUnauthorized();      // id does not exist
    }
}

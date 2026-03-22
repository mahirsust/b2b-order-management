<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->buyer()->create();
        $token = $user->createToken('auth-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/auth/logout');

        $response->assertStatus(200)
            ->assertJson(['message' => 'Logged out successfully']);
    }

    public function test_logout_revokes_all_tokens(): void
    {
        $user = User::factory()->buyer()->create();
        $user->createToken('token-1');
        $user->createToken('token-2');
        $token = $user->createToken('token-3')->plainTextToken;

        $this->assertEquals(3, $user->tokens()->count());

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/auth/logout');

        $this->assertEquals(0, $user->fresh()->tokens()->count());
    }

    public function test_logout_fails_if_unauthenticated(): void
    {
        $response = $this->postJson('/api/auth/logout');

        $response->assertStatus(401);
    }

    public function test_token_is_invalid_after_logout(): void
    {
        $user = User::factory()->buyer()->create();
        $token = $user->createToken('auth-token')->plainTextToken;

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/auth/logout');

        $this->app['auth']->forgetGuards();

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/auth/me');

        $response->assertStatus(401);
    }
}

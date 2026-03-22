<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'buyer',
            'company_name' => 'Acme Corp',
        ], $overrides);
    }

    public function test_buyer_can_register(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/auth/register', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email', 'role'],
                'token',
            ]);
    }

    public function test_supplier_can_register(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/auth/register', $this->validPayload(['role' => 'supplier']));

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'role' => 'supplier',
        ]);
    }

    public function test_register_creates_user_in_database(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/register', $this->validPayload());

        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'role' => 'buyer',
            'company_name' => 'Acme Corp',
            'status' => 'active',
        ]);
    }

    public function test_register_returns_auth_token(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/auth/register', $this->validPayload());

        $response->assertStatus(201);
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_register_sends_verification_email(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/register', $this->validPayload());

        $user = User::where('email', 'john@example.com')->first();
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_register_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'john@example.com']);

        $response = $this->postJson('/api/auth/register', $this->validPayload());

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_register_fails_without_required_fields(): void
    {
        $response = $this->postJson('/api/auth/register', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password', 'role', 'company_name']);
    }

    public function test_register_fails_with_invalid_role(): void
    {
        $response = $this->postJson('/api/auth/register', $this->validPayload(['role' => 'admin']));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    public function test_register_fails_with_mismatched_password_confirmation(): void
    {
        $response = $this->postJson('/api/auth/register', $this->validPayload([
            'password_confirmation' => 'DifferentPassword123!',
        ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_register_fails_with_invalid_email(): void
    {
        $response = $this->postJson('/api/auth/register', $this->validPayload(['email' => 'not-an-email']));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_register_stores_optional_fields(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/register', $this->validPayload([
            'phone' => '1234567890',
            'address' => '123 Main St',
            'city' => 'New York',
            'state' => 'NY',
            'country' => 'USA',
            'postal_code' => '10001',
            'tax_id' => 'TAX-12345',
        ]));

        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'phone' => '1234567890',
            'city' => 'New York',
            'country' => 'USA',
            'tax_id' => 'TAX-12345',
        ]);
    }

    public function test_register_cannot_set_admin_role(): void
    {
        $response = $this->postJson('/api/auth/register', $this->validPayload(['role' => 'admin']));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    public function test_register_hashes_password(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/register', $this->validPayload());

        $user = User::where('email', 'john@example.com')->first();
        $this->assertNotEquals('Password123!', $user->password);
    }
}

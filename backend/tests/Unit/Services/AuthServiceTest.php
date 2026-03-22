<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuthService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AuthService();
    }

    public function test_register_creates_user_and_returns_token(): void
    {
        Notification::fake();

        $result = $this->service->register([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'Password123!',
            'role' => 'buyer',
            'company_name' => 'Acme Corp',
        ]);

        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('token', $result);
        $this->assertInstanceOf(User::class, $result['user']);
        $this->assertNotEmpty($result['token']);
        $this->assertDatabaseHas('users', ['email' => 'john@example.com']);
    }

    public function test_register_sets_status_to_active(): void
    {
        Notification::fake();

        $result = $this->service->register([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'Password123!',
            'role' => 'supplier',
            'company_name' => 'Supply Co',
        ]);

        $this->assertEquals('active', $result['user']->status);
    }

    public function test_register_hashes_password(): void
    {
        Notification::fake();

        $result = $this->service->register([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'Password123!',
            'role' => 'buyer',
            'company_name' => 'Acme Corp',
        ]);

        $this->assertTrue(Hash::check('Password123!', $result['user']->fresh()->password));
    }

    public function test_register_stores_optional_fields_as_null(): void
    {
        Notification::fake();

        $result = $this->service->register([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'Password123!',
            'role' => 'buyer',
            'company_name' => 'Acme Corp',
        ]);

        $user = $result['user']->fresh();
        $this->assertNull($user->phone);
        $this->assertNull($user->address);
        $this->assertNull($user->city);
    }

    public function test_login_returns_user_and_token(): void
    {
        User::factory()->buyer()->create(['email' => 'test@example.com']);

        $result = $this->service->login('test@example.com', 'password');

        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('token', $result);
        $this->assertInstanceOf(User::class, $result['user']);
        $this->assertNotEmpty($result['token']);
    }

    public function test_login_throws_exception_for_wrong_password(): void
    {
        User::factory()->create(['email' => 'test@example.com']);

        $this->expectException(ValidationException::class);

        $this->service->login('test@example.com', 'wrong-password');
    }

    public function test_login_throws_exception_for_nonexistent_user(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->login('nobody@example.com', 'password');
    }

    public function test_login_throws_exception_for_suspended_user(): void
    {
        User::factory()->suspended()->create(['email' => 'test@example.com']);

        $this->expectException(ValidationException::class);

        $this->service->login('test@example.com', 'password');
    }

    public function test_login_throws_exception_for_inactive_user(): void
    {
        User::factory()->inactive()->create(['email' => 'test@example.com']);

        $this->expectException(ValidationException::class);

        $this->service->login('test@example.com', 'password');
    }

    public function test_login_deletes_existing_tokens_before_creating_new(): void
    {
        $user = User::factory()->create(['email' => 'test@example.com']);
        $user->createToken('old-token-1');
        $user->createToken('old-token-2');

        $this->assertEquals(2, $user->tokens()->count());

        $this->service->login('test@example.com', 'password');

        $this->assertEquals(1, $user->fresh()->tokens()->count());
    }

    public function test_logout_deletes_all_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('token-1');
        $user->createToken('token-2');

        $this->assertEquals(2, $user->tokens()->count());

        $this->service->logout($user);

        $this->assertEquals(0, $user->fresh()->tokens()->count());
    }
}

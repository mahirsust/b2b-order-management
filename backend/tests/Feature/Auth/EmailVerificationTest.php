<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function signedVerificationUrl(User $user): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );
    }

    public function test_user_can_verify_email_with_valid_signed_url(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->getJson($this->signedVerificationUrl($user));

        $response->assertStatus(200)
            ->assertJson(['message' => 'Email verified successfully.']);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_verification_fails_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => 'invalid-hash',
            ]
        );

        $response = $this->getJson($url);

        $response->assertStatus(403);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_verification_fails_with_unsigned_url(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->getJson("/api/auth/email/verify/{$user->id}/" . sha1($user->email));

        $response->assertStatus(403);
    }

    public function test_already_verified_user_gets_appropriate_message(): void
    {
        $user = User::factory()->create(); // verified by default

        $response = $this->getJson($this->signedVerificationUrl($user));

        $response->assertStatus(200)
            ->assertJson(['message' => 'Email already verified.']);
    }

    public function test_verification_fails_with_nonexistent_user(): void
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => 99999,
                'hash' => sha1('fake@example.com'),
            ]
        );

        $response = $this->getJson($url);

        $response->assertStatus(404);
    }

    public function test_authenticated_user_can_resend_verification(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();
        $token = $user->createToken('auth-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/auth/email/resend');

        $response->assertStatus(200)
            ->assertJson(['message' => 'Verification link sent.']);
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_already_verified_user_gets_message_on_resend(): void
    {
        Notification::fake();

        $user = User::factory()->create(); // verified by default
        $token = $user->createToken('auth-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/auth/email/resend');

        $response->assertStatus(200)
            ->assertJson(['message' => 'Email already verified.']);
        Notification::assertNotSentTo($user, VerifyEmailNotification::class);
    }

    public function test_resend_fails_if_unauthenticated(): void
    {
        $response = $this->postJson('/api/auth/email/resend');

        $response->assertStatus(401);
    }
}

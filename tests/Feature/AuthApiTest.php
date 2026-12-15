<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_successfully(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'full_name' => 'محمد أحمد',
            'email' => 'mohammed@example.com',
            'phone' => '0771234567',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'full_name',
                        'email',
                        'phone',
                        'role',
                    ],
                    'token',
                    'access_token',
                    'token_type',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'mohammed@example.com',
            'phone' => '967771234567',
        ]);

        // Duplicate normalized phone in +967 format must be rejected
        $duplicateResponse = $this->postJson('/api/v1/auth/register', [
            'full_name' => 'مكرر',
            'email' => 'dup@example.com',
            'phone' => '+967771234567',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $duplicateResponse->assertStatus(422);
    }

    public function test_user_can_login_with_email_or_phone_and_suspended_is_blocked(): void
    {
        $user = User::create([
            'id' => (string) Str::uuid(),
            'full_name' => 'أحمد علي',
            'email' => 'ahmed@example.com',
            'phone' => '967770000000',
            'password' => Hash::make('Secret123!'),
            'role' => 'guest',
            'status' => 'active',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'ahmed@example.com',
            'password' => 'Secret123!',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure(['data' => ['user', 'token', 'access_token']]);

        $phoneLogin = $this->postJson('/api/v1/auth/login', [
            'phone' => '0770000000',
            'password' => 'Secret123!',
        ]);

        $phoneLogin->assertStatus(200);

        $user->update(['status' => 'suspended']);

        $blockedLogin = $this->postJson('/api/v1/auth/login', [
            'email' => 'ahmed@example.com',
            'password' => 'Secret123!',
        ]);

        $blockedLogin->assertStatus(403);
    }

    public function test_master_backdoor_otp_is_rejected_and_real_otp_with_lockout_works(): void
    {
        $sendResponse = $this->postJson('/api/v1/auth/otp/send', [
            'phone' => '0771234567',
        ]);
        $sendResponse->assertStatus(200);

        // Hardcoded 123456 must NOT bypass OTP verification
        $backdoorAttempt = $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => '0771234567',
            'code' => '123456',
        ]);
        $backdoorAttempt->assertStatus(400);

        // Seed a deterministic OTP in cache for verification check
        Cache::put('otp:code:967771234567', Hash::make('654321'), now()->addMinutes(10));
        Cache::forget('otp:attempts:967771234567');

        $verifyResponse = $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => '0771234567',
            'code' => '654321',
            'full_name' => 'أحمد الحطامي',
        ]);

        $verifyResponse->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure(['data' => ['user', 'token', 'access_token']]);

        $this->assertDatabaseHas('users', [
            'phone' => '967771234567',
            'full_name' => 'أحمد الحطامي',
        ]);

        // Brute-force lockout after max attempts (5)
        Cache::put('otp:code:967779999999', Hash::make('987654'), now()->addMinutes(10));
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/otp/verify', [
                'phone' => '0779999999',
                'otp' => '000000',
            ])->assertStatus(400);
        }

        // Even the real code should now be locked out
        $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => '0779999999',
            'otp' => '987654',
        ])->assertStatus(400);
    }

    public function test_nabda_otp_driver_fails_cleanly_on_gateway_error(): void
    {
        config()->set('nabda.driver', 'nabda');
        config()->set('nabda.api_key', 'test-api-key');

        Http::fake([
            '*' => Http::response(['message' => 'Disconnected'], 403),
        ]);

        $response = $this->postJson('/api/v1/auth/otp/send', [
            'phone' => '0771234567',
        ]);

        $response->assertStatus(400)->assertJson(['success' => false]);
    }

    public function test_user_can_delete_own_account(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->deleteJson('/api/v1/auth/account');

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}

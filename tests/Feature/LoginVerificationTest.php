<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LoginVerification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginVerificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unauthenticated_visitors_are_redirected_to_dedicated_login_page(): void
    {
        foreach (['/', '/counter', '/dashboard', '/pos', '/sales', '/medicines', '/inventory', '/reports', '/employees', '/settings'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }

        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Station Access Authentication')
            ->assertSee('Email or Staff Username')
            ->assertSee('Forgot Password?')
            ->assertDontSee('Require 6-Digit Login Verification')
            ->assertDontSee('Encrypted MySQL Session');
    }

    public function test_two_step_login_verification_and_resend_and_replay_protection(): void
    {
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();

        // Step 1: Login with requireVerification => true
        $step1 = $this->postJson('/api/v1/auth/login', [
            'username' => 'huzaifazafi',
            'password' => 'huzaifa2806',
            'requireVerification' => true,
        ]);

        $step1->assertStatus(200)
            ->assertJsonPath('data.requiresVerification', true)
            ->assertJsonStructure([
                'data' => ['requiresVerification', 'verificationToken', 'maskedEmail', 'expiresInSeconds', 'devCode'],
            ]);

        $token = $step1->json('data.verificationToken');
        $devCode = $step1->json('data.devCode');
        $this->assertSame(6, strlen((string) $devCode));

        // Step 2a: Wrong code is rejected with 401 and increments attempts
        $this->postJson('/api/v1/auth/verify-login', [
            'verificationToken' => $token,
            'code' => $devCode === '000000' ? '999999' : '000000',
        ])->assertStatus(401);

        $this->assertSame(1, LoginVerification::query()->where('token', $token)->firstOrFail()->attempts);

        // Step 2b: Resend code issues a fresh token & code
        $resend = $this->postJson('/api/v1/auth/resend-verification', [
            'verificationToken' => $token,
        ])->assertStatus(200);

        $freshToken = $resend->json('data.verificationToken');
        $freshCode = $resend->json('data.devCode');

        // Step 2c: Correct code completes login & records verification timestamp
        $verify = $this->postJson('/api/v1/auth/verify-login', [
            'verificationToken' => $freshToken,
            'code' => $freshCode,
        ]);

        $verify->assertStatus(200)
            ->assertJsonStructure(['data' => ['token', 'user']])
            ->assertJsonPath('data.user.username', 'huzaifazafi');

        $admin->refresh();
        $this->assertNotNull($admin->email_verified_at);
        $this->assertNotNull($admin->last_login_at);

        // Step 2d: Replaying an already-used token is rejected
        $this->postJson('/api/v1/auth/verify-login', [
            'verificationToken' => $freshToken,
            'code' => $freshCode,
        ])->assertStatus(401);
    }

    public function test_account_locks_temporarily_after_five_failed_login_attempts(): void
    {
        $emp = Employee::query()->create([
            'employee_id' => 'EMP-LOCK-TEST',
            'name' => 'Lockout Test Staff',
            'username' => 'lockoutstaff',
            'email' => 'lockout@abm.test',
            'password' => Hash::make('correct123'),
            'role' => 'Employee',
            'status' => 'Active',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'username' => 'lockoutstaff',
                'password' => 'wrongpass',
            ])->assertStatus(401);
        }

        // 6th attempt even with correct password is blocked with 429 until lockout expires
        $this->postJson('/api/v1/auth/login', [
            'username' => 'lockoutstaff',
            'password' => 'correct123',
        ])->assertStatus(429);

        $emp->refresh();
        $this->assertNotNull($emp->locked_until);
        $this->assertTrue($emp->locked_until->isFuture());
    }
}

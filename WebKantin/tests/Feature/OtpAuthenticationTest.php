<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\OneTimePasswords\Notifications\OneTimePasswordNotification;

uses(RefreshDatabase::class);

/**
 * AuthController mewajibkan captcha pada POST /api/auth/send-otp.
 * Token disimpan di cache dengan kunci "captcha:{token}" dan dihapus setelah
 * dipakai — jadi setiap request butuh token baru.
 *
 * @return array{captcha_token: string, captcha_answer: string}
 */
function otpCaptcha(string $answer = '42'): array
{
    $token = (string) Str::uuid();
    Cache::put('captcha:' . $token, $answer, 600);

    return ['captcha_token' => $token, 'captcha_answer' => $answer];
}

it('registers new emails and issues a Sanctum token after OTP verification', function () {
    Notification::fake();

    $this->postJson('/api/auth/send-otp', array_merge([
        'email' => '  OTP-New-User@GMAIL.COM  ',
    ], otpCaptcha()))->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'OTP terkirim',
            'is_new_user' => true,
        ]);

    $user = User::where('email', 'otp-new-user@gmail.com')->firstOrFail();
    $otp = $user->oneTimePasswords()->firstOrFail()->password;

    Notification::assertSentTo($user, OneTimePasswordNotification::class);

    $response = $this->postJson('/api/auth/verify-otp', [
        'email' => $user->email,
        'otp' => $otp,
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.email', $user->email)
        ->assertJsonPath('data.user.name', 'otp-new-user')
        ->assertJsonStructure(['data' => ['user', 'token']]);

    expect($response->json('data.token'))->toBeString()->not->toBeEmpty();
    expect($user->fresh()->email_verified_at)->not->toBeNull();
    expect($user->tokens()->firstOrFail()->expires_at)->not->toBeNull();
});

it('sends an OTP to existing users without registering another account', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'otp-existing-user@gmail.com']);

    $this->postJson('/api/auth/send-otp', array_merge([
        'email' => $user->email,
    ], otpCaptcha()))->assertOk()
        ->assertJsonPath('is_new_user', false);

    expect(User::where('email', $user->email)->count())->toBe(1);
    Notification::assertSentTo($user, OneTimePasswordNotification::class);
});

it('rate limits repeated OTP requests for the same email', function () {
    Notification::fake();

    foreach (range(1, 3) as $_) {
        $this->postJson('/api/auth/send-otp', array_merge([
            'email' => 'otp-rate-limited@gmail.com',
        ], otpCaptcha()))->assertOk();
    }

    $this->postJson('/api/auth/send-otp', array_merge([
        'email' => 'otp-rate-limited@gmail.com',
    ], otpCaptcha()))->assertTooManyRequests()
        ->assertJsonPath('success', false);
});

it('rejects invalid email addresses and malformed OTP values', function () {
    $this->postJson('/api/auth/send-otp', array_merge([
        'email' => 'not-an-email',
    ], otpCaptcha()))->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $this->postJson('/api/auth/verify-otp', [
        'email' => 'valid@gmail.com',
        'otp' => '12345',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('otp');
});

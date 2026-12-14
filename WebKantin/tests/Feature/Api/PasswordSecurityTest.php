<?php

use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

/**
 * AuthController mewajibkan captcha pada POST /api/forgot-password.
 * Token disimpan di cache dengan kunci "captcha:{token}" dan dihapus setelah
 * dipakai — jadi setiap request butuh token baru.
 *
 * @return array{captcha_token: string, captcha_answer: string}
 */
function passwordCaptcha(string $answer = '42'): array
{
    $token = (string) Str::uuid();
    Cache::put('captcha:' . $token, $answer, 600);

    return ['captcha_token' => $token, 'captcha_answer' => $answer];
}

beforeEach(function () {
    RateLimiter::clear('forgot-password:'.hash('sha256', 'user@example.com'));
    RateLimiter::clear('forgot-password:'.hash('sha256', 'tidakada@example.com'));
});

it('change_password_requires_correct_old_password', function () {
    $user = User::factory()->create(['password' => Hash::make('password123')]);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/change-password', [
        'old_password' => 'salah12345',
        'new_password' => 'newpassword123',
        'new_password_confirmation' => 'newpassword123',
    ]);

    $response->assertStatus(422)->assertJson([
        'success' => false,
        'message' => 'Password lama salah.',
    ]);

    $user->refresh();
    expect(Hash::check('password123', $user->password))->toBeTrue();
});

it('change_password_rejects_weak_new_password', function () {
    $user = User::factory()->create(['password' => Hash::make('password123')]);
    Sanctum::actingAs($user);

    $this->postJson('/api/change-password', [
        'old_password' => 'password123',
        'new_password' => 'short',
        'new_password_confirmation' => 'short',
    ])->assertStatus(422);

    $this->postJson('/api/change-password', [
        'old_password' => 'password123',
        'new_password' => 'password123',
        'new_password_confirmation' => 'password123',
    ])->assertStatus(422);

    $user->refresh();
    expect(Hash::check('password123', $user->password))->toBeTrue();
});

it('change_password_revokes_other_sanctum_tokens_but_keeps_current', function () {
    $user = User::factory()->create(['password' => Hash::make('password123')]);
    $currentToken = $user->createToken('current-device');
    $otherToken = $user->createToken('other-device');

    $response = $this->withToken($currentToken->plainTextToken)->postJson('/api/change-password', [
        'old_password' => 'password123',
        'new_password' => 'newpassword123',
        'new_password_confirmation' => 'newpassword123',
    ]);

    $response->assertOk()->assertJson(['success' => true]);
    expect($user->tokens()->pluck('id')->all())->toBe([$currentToken->accessToken->id]);
    $this->assertDatabaseMissing('personal_access_tokens', ['id' => $otherToken->accessToken->id]);
});

it('forgot_password_does_not_reveal_unregistered_email', function () {
    Mail::fake();

    $this->postJson('/api/forgot-password', array_merge([
        'email' => 'tidakada@example.com',
    ], passwordCaptcha()))
        ->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Jika email terdaftar, kode reset telah dikirim.',
        ]);

    Mail::assertNothingQueued();
    Mail::assertNothingSent();
});

it('forgot_password_sends_reset_email_for_existing_user', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => 'user@example.com']);

    $this->postJson('/api/forgot-password', array_merge([
        'email' => 'user@example.com',
    ], passwordCaptcha()))
        ->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Jika email terdaftar, kode reset telah dikirim.',
        ]);

    Mail::assertQueued(ResetPasswordMail::class, function (ResetPasswordMail $mail) use ($user) {
        return $mail->hasTo($user->email);
    });
});

it('reset_password_accepts_valid_token_and_revokes_sanctum', function () {
    $user = User::factory()->create(['password' => Hash::make('oldpassword123')]);
    $user->createToken('old-device');
    $token = Password::broker()->createToken($user);

    $this->postJson('/api/reset-password', [
        'email' => $user->email,
        'token' => $token,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertOk()->assertJson([
        'success' => true,
        'message' => 'Password berhasil direset. Silakan login dengan password baru.',
    ]);

    $user->refresh();
    expect(Hash::check('newpassword123', $user->password))->toBeTrue();
    expect($user->tokens()->count())->toBe(0);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
});

it('reset_password_rejects_expired_token', function () {
    $user = User::factory()->create(['password' => Hash::make('oldpassword123')]);
    $token = Password::broker()->createToken($user);

    DB::table('password_reset_tokens')->where('email', $user->email)->update([
        'created_at' => now()->subMinutes(61),
    ]);

    $this->postJson('/api/reset-password', [
        'email' => $user->email,
        'token' => $token,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertStatus(422)->assertJson([
        'success' => false,
        'message' => 'Token reset password tidak valid atau sudah kedaluwarsa.',
    ]);

    $user->refresh();
    expect(Hash::check('oldpassword123', $user->password))->toBeTrue();
});

it('reset_password_rejects_invalid_token', function () {
    $user = User::factory()->create(['password' => Hash::make('oldpassword123')]);
    Password::broker()->createToken($user);

    $this->postJson('/api/reset-password', [
        'email' => $user->email,
        'token' => 'token-salah',
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertStatus(422)->assertJson([
        'success' => false,
        'message' => 'Token reset password tidak valid atau sudah kedaluwarsa.',
    ]);

    $user->refresh();
    expect(Hash::check('oldpassword123', $user->password))->toBeTrue();
});

it('forgot_password_rate_limit_returns_generic_response', function () {
    Mail::fake();
    RateLimiter::clear('forgot-password:'.hash('sha256', 'user@example.com'));
    User::factory()->create(['email' => 'user@example.com']);

    for ($i = 0; $i < 3; $i++) {
        $this->postJson('/api/forgot-password', array_merge([
            'email' => 'user@example.com',
        ], passwordCaptcha()))
            ->assertOk()
            ->assertJson(['success' => true, 'message' => 'Jika email terdaftar, kode reset telah dikirim.']);
    }
    Mail::assertQueued(ResetPasswordMail::class, 3);

    $this->postJson('/api/forgot-password', array_merge([
        'email' => 'user@example.com',
    ], passwordCaptcha()))
        ->assertOk()
        ->assertJson(['success' => true, 'message' => 'Jika email terdaftar, kode reset telah dikirim.']);

    Mail::assertQueued(ResetPasswordMail::class, 3); // tetap 3
});

it('reset_password_rejects_mismatched_confirmation', function () {
    $user = User::factory()->create(['password' => Hash::make('oldpassword123')]);
    $token = Password::broker()->createToken($user);

    $this->postJson('/api/reset-password', [
        'email' => $user->email,
        'token' => $token,
        'password' => 'newpassword123',
        'password_confirmation' => 'beda12345678',
    ])->assertStatus(422);

    $user->refresh();
    expect(Hash::check('oldpassword123', $user->password))->toBeTrue();
});

it('change_password_rejects_same_as_old', function () {
    $user = User::factory()->create(['password' => Hash::make('password123')]);
    Sanctum::actingAs($user);

    $this->postJson('/api/change-password', [
        'old_password' => 'password123',
        'new_password' => 'password123',
        'new_password_confirmation' => 'password123',
    ])->assertStatus(422);

    $user->refresh();
    expect(Hash::check('password123', $user->password))->toBeTrue();
});

it('change_password_sends_password_changed_email', function () {
    Mail::fake();
    $user = User::factory()->create(['password' => Hash::make('password123')]);
    Sanctum::actingAs($user);

    $this->postJson('/api/change-password', [
        'old_password' => 'password123',
        'new_password' => 'newpassword123',
        'new_password_confirmation' => 'newpassword123',
    ])->assertOk();

    Mail::assertQueued(\App\Mail\PasswordChangedMail::class, fn ($mail) => $mail->hasTo($user->email));
});

it('reset_password_sends_password_changed_email', function () {
    Mail::fake();
    $user = User::factory()->create(['password' => Hash::make('oldpassword123')]);
    $token = Password::broker()->createToken($user);

    $this->postJson('/api/reset-password', [
        'email' => $user->email,
        'token' => $token,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertOk();

    Mail::assertQueued(\App\Mail\PasswordChangedMail::class, fn ($mail) => $mail->hasTo($user->email));
});

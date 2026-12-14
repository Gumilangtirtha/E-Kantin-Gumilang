<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

it('updates profile details and stores an optional profile photo', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $chunk = static function (string $type, string $data): string {
        return pack('N', strlen($data))
            . $type
            . $data
            . pack('N', crc32($type . $data));
    };
    $png = "\x89PNG\r\n\x1a\n"
        . $chunk('IHDR', pack('NNCCCCC', 1, 1, 8, 2, 0, 0, 0))
        . $chunk('IDAT', gzcompress("\x00\xff\x00\x00"))
        . $chunk('IEND', '');

    $response = $this->actingAs($user, 'sanctum')->post('/api/profile', [
        '_method' => 'PUT',
        'name' => 'Ayu Santoso',
        'email' => 'ayu@example.com',
        'photo_profile' => UploadedFile::fake()->createWithContent('profile.png', $png),
    ], ['Accept' => 'application/json']);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.name', 'Ayu Santoso')
        ->assertJsonPath('data.email', 'ayu@example.com');

    $path = $user->fresh()->photo_profile;
    expect($path)->toStartWith('profiles/');
    Storage::disk('public')->assertExists($path);
    expect($response->json('data.photo_profile'))->toEndWith($path);
});

it('returns the saved profile photo in the current-user endpoint', function () {
    $user = User::factory()->create(['photo_profile' => 'profiles/avatar.jpg']);

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('user.photo_profile', asset('storage/profiles/avatar.jpg'));
});

it('verifies the old password before changing it', function () {
    $user = User::factory()->create(['password' => Hash::make('old-password')]);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/change-password', [
            'old_password' => 'incorrect-password',
            'new_password' => 'new-password',
            'new_password_confirmation' => 'new-password',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/change-password', [
            'old_password' => 'old-password',
            'new_password' => 'new-password',
            'new_password_confirmation' => 'new-password',
        ])
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});

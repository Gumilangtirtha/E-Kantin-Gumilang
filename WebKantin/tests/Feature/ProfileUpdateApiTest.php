<?php

use App\Models\User;

it('updates the authenticated user profile and permits their current email', function () {
    $user = User::factory()->create([
        'name' => 'Nama Lama',
        'email' => 'lama@example.com',
    ]);

    $this->actingAs($user, 'sanctum')
        ->putJson('/api/profile', [
            'name' => 'Nama Baru',
            'email' => 'lama@example.com',
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Profil berhasil diperbarui.')
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.name', 'Nama Baru')
        ->assertJsonPath('data.email', 'lama@example.com');

    expect($user->fresh()->name)->toBe('Nama Baru');
});

it('rejects duplicate email addresses and requires authentication', function () {
    $user = User::factory()->create(['email' => 'user@example.com']);
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($user, 'sanctum')
        ->putJson('/api/profile', [
            'name' => 'Nama Baru',
            'email' => 'taken@example.com',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonValidationErrors('email');

    expect($user->fresh()->email)->toBe('user@example.com');

    $this->app['auth']->forgetGuards();
    $this->putJson('/api/profile', [
        'name' => 'Nama Baru',
        'email' => 'new@example.com',
    ])->assertUnauthorized();
});

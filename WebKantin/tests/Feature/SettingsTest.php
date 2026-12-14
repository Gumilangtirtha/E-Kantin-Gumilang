<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('settings page initializes defaults in the database', function () {
    $response = $this
        ->actingAs(User::factory()->create())
        ->get(route('settings.index'));

    $response->assertOk()
        ->assertViewHas('settings', fn (array $settings) => $settings['app_name'] === 'E-Kantin'
            && (int) $settings['service_fee'] === 2000
            && $settings['canteen_open_time'] === '07:00');

    $this->assertDatabaseHas('settings', [
        'key' => 'auto_accept_orders',
        'value' => '1',
        'type' => 'boolean',
    ]);
});

test('settings and uploaded images are persisted', function () {
    Storage::fake('public');
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');

    $response = $this
        ->actingAs(User::factory()->create())
        ->put(route('settings.update'), [
            'app_name' => 'Kantin Sekolah',
            'service_fee' => 3500,
            'canteen_open_time' => '08:00',
            'canteen_close_time' => '16:00',
            'whatsapp_number' => '08123456789',
            'admin_email' => 'admin@example.com',
            'canteen_address' => 'Gedung Utama',
            'mode_maintenance' => '0',
            'auto_accept_orders' => '1',
            'app_logo' => UploadedFile::fake()->createWithContent('logo.png', $png),
            'admin_avatar' => UploadedFile::fake()->createWithContent('admin.png', $png),
        ]);

    $response->assertRedirect(route('settings.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('settings', [
        'key' => 'app_name',
        'value' => 'Kantin Sekolah',
        'type' => 'text',
    ]);
    $this->assertDatabaseHas('settings', [
        'key' => 'service_fee',
        'value' => '3500',
        'type' => 'number',
    ]);
    $this->assertDatabaseHas('settings', [
        'key' => 'mode_maintenance',
        'value' => '0',
        'type' => 'boolean',
    ]);

    foreach (['app_logo', 'admin_avatar'] as $key) {
        $setting = Setting::query()->where('key', $key)->firstOrFail();
        $this->assertSame('image', $setting->type);
        $this->assertStringStartsWith('settings/', $setting->value);
        Storage::disk('public')->assertExists($setting->value);
    }
});

<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class SettingsController extends Controller
{
    private const DEFAULTS = [
        'app_name' => ['value' => 'E-Kantin', 'type' => 'text'],
        'service_fee' => ['value' => '2000', 'type' => 'number'],
        'canteen_open_time' => ['value' => '07:00', 'type' => 'time'],
        'canteen_close_time' => ['value' => '17:00', 'type' => 'time'],
        'whatsapp_number' => ['value' => '', 'type' => 'text'],
        'admin_email' => ['value' => '', 'type' => 'email'],
        'canteen_address' => ['value' => '', 'type' => 'textarea'],
        'mode_maintenance' => ['value' => '0', 'type' => 'boolean'],
        'auto_accept_orders' => ['value' => '1', 'type' => 'boolean'],
        'app_logo' => ['value' => null, 'type' => 'image'],
        'admin_avatar' => ['value' => null, 'type' => 'image'],
    ];

    public function index(): View
    {
        foreach (self::DEFAULTS as $key => $default) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $default['value'], 'type' => $default['type']]
            );
        }

        $settings = Setting::query()->pluck('value', 'key')->all();
        $settings['app_logo'] = $this->normalizePublicPath($settings['app_logo'] ?? null);
        $settings['admin_avatar'] = $this->normalizePublicPath($settings['admin_avatar'] ?? null);
        $settings['app_logo_url'] = ! empty($settings['app_logo'])
            ? Storage::disk('public')->url($settings['app_logo'])
            : null;
        $settings['admin_avatar_url'] = ! empty($settings['admin_avatar'])
            ? Storage::disk('public')->url($settings['admin_avatar'])
            : null;

        return view('settings.index', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:255'],
            'service_fee' => ['required', 'integer', 'min:0'],
            'canteen_open_time' => ['required', 'date_format:H:i'],
            'canteen_close_time' => ['required', 'date_format:H:i', 'after:canteen_open_time'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'admin_email' => ['nullable', 'email', 'max:255'],
            'canteen_address' => ['nullable', 'string', 'max:2000'],
            'mode_maintenance' => ['required', 'boolean'],
            'auto_accept_orders' => ['required', 'boolean'],
            'app_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'admin_avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $uploadedPaths = [];
        $oldSettingPaths = [];
        $user = $request->user();
        $oldPhotoProfile = $this->normalizePublicPath($user?->photo_profile);

        foreach (['app_logo', 'admin_avatar'] as $imageKey) {
            if (! $request->hasFile($imageKey)) {
                continue;
            }

            $path = $request->file($imageKey)->store('settings', 'public');
            if ($path === false) {
                throw new RuntimeException("Gagal menyimpan file {$imageKey}.");
            }

            $uploadedPaths[$imageKey] = $this->normalizePublicPath($path);
            $oldSettingPaths[$imageKey] = $this->normalizePublicPath(
                Setting::query()->where('key', $imageKey)->value('value')
            );
        }

        $types = [
            'app_name' => 'text',
            'service_fee' => 'number',
            'canteen_open_time' => 'time',
            'canteen_close_time' => 'time',
            'whatsapp_number' => 'text',
            'admin_email' => 'email',
            'canteen_address' => 'textarea',
            'mode_maintenance' => 'boolean',
            'auto_accept_orders' => 'boolean',
        ];

        try {
            DB::transaction(function () use ($validated, $types, $uploadedPaths, $user): void {
                foreach ($types as $key => $type) {
                    $value = match ($type) {
                        'boolean' => (string) (int) $validated[$key],
                        default => (string) ($validated[$key] ?? ''),
                    };

                    Setting::updateOrCreate(
                        ['key' => $key],
                        ['value' => $value, 'type' => $type]
                    );
                }

                foreach ($uploadedPaths as $key => $path) {
                    Setting::updateOrCreate(
                        ['key' => $key],
                        ['value' => $path, 'type' => 'image']
                    );
                }

                // Foto Profil Admin juga disimpan ke kolom photo_profile pada tabel users
                // agar API Android (profile/me/update) tetap sinkron.
                if ($user && isset($uploadedPaths['admin_avatar'])) {
                    $user->photo_profile = $uploadedPaths['admin_avatar'];
                    $user->save();
                }
            });
        } catch (Throwable $exception) {
            foreach ($uploadedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        foreach ($oldSettingPaths as $key => $oldPath) {
            if (! $oldPath || in_array($oldPath, $uploadedPaths, true)) {
                continue;
            }

            // Jangan hapus file admin_avatar lama jika masih dipakai sebagai photo_profile user.
            if ($key === 'admin_avatar' && $oldPath === $this->normalizePublicPath($user?->photo_profile)) {
                continue;
            }

            Storage::disk('public')->delete($oldPath);
        }

        // Hapus photo_profile lama user jika berbeda dari file baru dan bukan file setting lama.
        if ($user && isset($uploadedPaths['admin_avatar']) && $oldPhotoProfile
            && $oldPhotoProfile !== $uploadedPaths['admin_avatar']
            && $oldPhotoProfile !== ($oldSettingPaths['admin_avatar'] ?? null)) {
            Storage::disk('public')->delete($oldPhotoProfile);
        }

        return redirect()
            ->route('settings.index')
            ->with('success', 'Pengaturan berhasil disimpan.');
    }

    private function normalizePublicPath(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return $path;
        }

        $path = ltrim($path, '/');

        return str_starts_with($path, 'public/')
            ? substr($path, strlen('public/'))
            : $path;
    }
}

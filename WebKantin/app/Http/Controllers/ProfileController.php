<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function show(Request $request): View
    {
        return view('profile', [
            'user' => $request->user(),
        ]);
    }

    public function edit(Request $request): View
    {
        // Fase 7 — halaman Profil Saya yang rapi (info akun + ubah password).
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            $request->validate([
                'avatar' => ['image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
            ]);

            // Hapus foto lama jika ada
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            // Simpan foto baru
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $path;
        }

        // Handle remove avatar (checkbox)
        if ($request->boolean('remove_avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = null;
        }

        if ($request->has('name')) {
            $user->name = $validated['name'];
        }

        if ($request->has('email')) {
            $user->email = $validated['email'];
        }

        if ($request->filled('password')) {
            $user->password = Hash::make($validated['password']);
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile')->with('status', 'profile-updated');
    }

    /**
     * Fase 7 — Ubah password dari halaman Profil Saya (admin & pemilik kantin).
     *
     * Sengaja dipisah dari [update] agar aturannya eksplisit dan tidak
     * tercampur dengan perubahan nama/email/avatar:
     *   • current_password WAJIB cocok (Hash::check),
     *   • password baru minimal 8 karakter + konfirmasi sama,
     *   • password baru tidak boleh sama dengan yang lama.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validator = validator($request->all(), [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $validator->after(function ($validator) use ($request) {
            $user = $request->user();

            if (! $user || ! Hash::check((string) $request->input('current_password'), (string) $user->password)) {
                $validator->errors()->add('current_password', 'Password saat ini salah.');
            }
        });

        $validated = $validator->validate();

        $user = $request->user();
        $user->password = Hash::make($validated['password']);
        $user->save();

        Log::info('Profil: password diubah', ['user_id' => $user->id]);

        return Redirect::route('profile')->with('success', 'Password berhasil diubah.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
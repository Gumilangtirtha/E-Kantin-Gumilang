@extends('layouts.admin')

@section('title', 'Profil Saya')
@section('page-title', 'Profil Saya')
@section('page-subtitle', 'Kelola data akun dan keamanan password Anda')

@section('content')
@php
    $roleLabel = $user->isPlatformAdmin()
        ? 'Admin'
        : ($user->role === \App\Models\User::ROLE_KANTIN ? 'Kantin' : ucfirst((string) $user->role));

    $roleStyle = match ($roleLabel) {
        'Admin' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
        'Kantin' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300',
        default => 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
    };
@endphp

<div class="space-y-6 animate-fade-in-up">

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300">
            <i class="fas fa-circle-check mr-2"></i>{{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 dark:border-rose-800 dark:bg-rose-900/30 dark:text-rose-300">
            <i class="fas fa-triangle-exclamation mr-2"></i>{{ $errors->first() }}
        </div>
    @endif

    {{-- ═══ Info akun ═══ --}}
    <div class="admin-panel rounded-2xl p-6 shadow-sm">
        <div class="flex flex-wrap items-center gap-4">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-primary-700 to-primary-500 text-xl font-bold text-white">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>

            <div class="min-w-0 flex-1">
                <p class="truncate text-lg font-bold text-slate-900 dark:text-white">{{ $user->name }}</p>
                <p class="truncate text-sm text-slate-500 dark:text-slate-400">{{ $user->email }}</p>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-3 py-1 text-[10px] font-bold uppercase tracking-wider {{ $roleStyle }}">
                        {{ $roleLabel }}
                    </span>
                    <span class="rounded-full px-3 py-1 text-[10px] font-bold uppercase tracking-wider {{ $user->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300' }}">
                        {{ $user->is_active ? 'Aktif' : 'Suspend' }}
                    </span>
                </div>
            </div>

            <a href="{{ route('profile') }}"
               class="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-100 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800">
                <i class="fas fa-camera"></i> Kelola Foto & Nama
            </a>
        </div>
    </div>

    {{-- ═══ Ubah password ═══ --}}
    <div class="admin-panel rounded-2xl p-6 shadow-sm">
        <div class="mb-5 flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-600 dark:bg-amber-900/40 dark:text-amber-300">
                <i class="fas fa-lock"></i>
            </div>
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Ubah Password</h2>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Minimal 8 karakter. Gunakan kombinasi huruf, angka, dan simbol agar akun lebih aman.
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('profile.password') }}" class="space-y-5 max-w-xl">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                    Password Saat Ini
                </label>
                <input type="password" name="current_password" id="current_password" required
                       autocomplete="current-password"
                       class="admin-form-input" placeholder="Password yang sedang dipakai">
                @error('current_password')
                    <p class="mt-1 text-sm text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                        Password Baru
                    </label>
                    <input type="password" name="password" id="password" required minlength="8"
                           autocomplete="new-password"
                           class="admin-form-input" placeholder="Minimal 8 karakter">
                    @error('password')
                        <p class="mt-1 text-sm text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                        Konfirmasi Password Baru
                    </label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8"
                           autocomplete="new-password"
                           class="admin-form-input" placeholder="Ketik ulang password baru">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-500 to-blue-600 px-5 py-2.5 font-semibold text-white shadow-md transition hover:from-blue-600 hover:to-blue-700">
                    <i class="fas fa-floppy-disk"></i> Simpan Password
                </button>
                <a href="{{ route('profile') }}"
                   class="rounded-lg border border-slate-300 px-5 py-2.5 font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800">
                    Kembali
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

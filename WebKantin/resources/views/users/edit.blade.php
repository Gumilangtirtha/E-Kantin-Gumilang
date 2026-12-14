@extends('layouts.admin')

@section('title', 'Edit Akun')
@section('page-title', 'Edit Akun')
@section('page-subtitle', $user->name . ' • ' . $user->email)

@section('content')
<div class="space-y-6 animate-fade-in-up">

    @if (session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 dark:border-rose-800 dark:bg-rose-900/30 dark:text-rose-300">
            <i class="fas fa-triangle-exclamation mr-2"></i>{{ session('error') }}
        </div>
    @endif

    <div class="admin-panel rounded-2xl p-6 shadow-sm">
        <form action="{{ route('admin.users.update', $user) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                        <i class="fas fa-user mr-2"></i>Nama Lengkap
                    </label>
                    <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required maxlength="255"
                           class="admin-form-input">
                    @error('name') <p class="mt-1 text-sm text-pink-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                        <i class="fas fa-envelope mr-2"></i>Email
                    </label>
                    <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required maxlength="255"
                           class="admin-form-input">
                    @error('email') <p class="mt-1 text-sm text-pink-500">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="role" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                        <i class="fas fa-user-tag mr-2"></i>Peran
                    </label>
                    <select name="role" id="role" required class="admin-form-input">
                        <option value="siswa" @selected(old('role', $user->role) === 'siswa')>Siswa</option>
                        <option value="kantin" @selected(old('role', $user->role) === 'kantin')>Kantin</option>
                        <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option>
                    </select>
                    @error('role') <p class="mt-1 text-sm text-pink-500">{{ $message }}</p> @enderror
                </div>

                @php
                    $currentKantinId = old('kantin_id', $user->kantin?->id);
                @endphp
                <div id="kantin-field">
                    <label for="kantin_id" class="mb-2 block text-sm font-semibold text-indigo-600 dark:text-indigo-400">
                        <i class="fas fa-store mr-2"></i>Kantin yang dikelola
                    </label>
                    <select name="kantin_id" id="kantin_id" class="admin-form-input">
                        <option value="">— Tidak terhubung —</option>
                        @foreach ($availableKantins as $kantin)
                            <option value="{{ $kantin->id }}" @selected((int) $currentKantinId === $kantin->id)>
                                {{ $kantin->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('kantin_id') <p class="mt-1 text-sm text-pink-500">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                        <i class="fas fa-lock mr-2"></i>Password Baru
                    </label>
                    <input type="password" name="password" id="password" minlength="8"
                           class="admin-form-input" placeholder="Kosongkan bila tidak diubah">
                    @error('password') <p class="mt-1 text-sm text-pink-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                        <i class="fas fa-lock mr-2"></i>Ulangi Password Baru
                    </label>
                    <input type="password" name="password_confirmation" id="password_confirmation" minlength="8"
                           class="admin-form-input" placeholder="Ketik ulang password baru">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs dark:border-slate-700 dark:bg-slate-800/60">
                    <p class="font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dompet</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                        {{ $user->wallet?->role ?? 'belum ada' }}
                    </p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs dark:border-slate-700 dark:bg-slate-800/60">
                    <p class="font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Saldo tersedia</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                        Rp{{ number_format((float) ($user->wallet->available_balance ?? 0), 0, ',', '.') }}
                    </p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs dark:border-slate-700 dark:bg-slate-800/60">
                    <p class="font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status akun</p>
                    <p class="mt-1 text-sm font-semibold {{ $user->is_active ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $user->is_active ? 'Aktif' : 'Suspend' }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-500 to-blue-600 px-5 py-2.5 font-semibold text-white shadow-md transition hover:from-blue-600 hover:to-blue-700">
                    <i class="fas fa-floppy-disk"></i> Simpan Perubahan
                </button>
                <a href="{{ route('admin.users.index') }}"
                   class="rounded-lg border border-slate-300 px-5 py-2.5 font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800">
                    Kembali
                </a>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var role = document.getElementById('role');
    var field = document.getElementById('kantin-field');
    var select = document.getElementById('kantin_id');

    function sync() {
        var isKantin = role.value === 'kantin';
        field.classList.toggle('opacity-40', !isKantin);
        select.required = isKantin;
    }

    role.addEventListener('change', sync);
    sync();
})();
</script>
@endsection

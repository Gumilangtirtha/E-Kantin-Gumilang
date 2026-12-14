@extends('layouts.admin')

@section('title', 'Akun Baru')
@section('page-title', 'Buat Akun Baru')
@section('page-subtitle', 'Tambah akun siswa, kantin, atau admin')

@section('content')
<div class="space-y-6 animate-fade-in-up">
    <div class="admin-panel rounded-2xl p-6 shadow-sm">
        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                        <i class="fas fa-user mr-2"></i>Nama Lengkap
                    </label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required maxlength="255"
                           class="admin-form-input" placeholder="Contoh: Budi Santoso">
                    @error('name') <p class="mt-1 text-sm text-pink-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                        <i class="fas fa-envelope mr-2"></i>Email
                    </label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required maxlength="255"
                           class="admin-form-input" placeholder="nama@sekolah.sch.id">
                    @error('email') <p class="mt-1 text-sm text-pink-500">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="role" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                        <i class="fas fa-user-tag mr-2"></i>Peran
                    </label>
                    <select name="role" id="role" required class="admin-form-input">
                        <option value="siswa" @selected(old('role', 'siswa') === 'siswa')>Siswa</option>
                        <option value="kantin" @selected(old('role') === 'kantin')>Kantin</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                    </select>
                    @error('role') <p class="mt-1 text-sm text-pink-500">{{ $message }}</p> @enderror
                </div>

                <div id="kantin-field" class="hidden">
                    <label for="kantin_id" class="mb-2 block text-sm font-semibold text-indigo-600 dark:text-indigo-400">
                        <i class="fas fa-store mr-2"></i>Kantin yang dikelola
                    </label>
                    <select name="kantin_id" id="kantin_id" class="admin-form-input">
                        <option value="">Pilih kantin</option>
                        @foreach ($availableKantins as $kantin)
                            <option value="{{ $kantin->id }}" @selected((int) old('kantin_id') === $kantin->id)>
                                {{ $kantin->nama }}
                            </option>
                        @endforeach
                    </select>
                    @if ($availableKantins->isEmpty())
                        <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                            Semua kantin sudah punya pengelola. Lepaskan dulu di halaman Edit akun lain.
                        </p>
                    @endif
                    @error('kantin_id') <p class="mt-1 text-sm text-pink-500">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                        <i class="fas fa-lock mr-2"></i>Password
                    </label>
                    <input type="password" name="password" id="password" required minlength="8"
                           class="admin-form-input" placeholder="Minimal 8 karakter">
                    @error('password') <p class="mt-1 text-sm text-pink-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                        <i class="fas fa-lock mr-2"></i>Ulangi Password
                    </label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8"
                           class="admin-form-input" placeholder="Ketik ulang password">
                </div>
            </div>

            <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-xs text-blue-700 dark:border-blue-800 dark:bg-blue-900/30 dark:text-blue-300">
                <i class="fas fa-circle-info mr-1"></i>
                Dompet (wallet) akun baru dibuat otomatis sesuai peran. Akun langsung aktif dan bisa login.
            </div>

            <div class="flex items-center gap-3">
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-500 to-blue-600 px-5 py-2.5 font-semibold text-white shadow-md transition hover:from-blue-600 hover:to-blue-700">
                    <i class="fas fa-floppy-disk"></i> Simpan Akun
                </button>
                <a href="{{ route('admin.users.index') }}"
                   class="rounded-lg border border-slate-300 px-5 py-2.5 font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800">
                    Batal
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
        field.classList.toggle('hidden', !isKantin);
        select.required = isKantin;
    }

    role.addEventListener('change', sync);
    sync();
})();
</script>
@endsection

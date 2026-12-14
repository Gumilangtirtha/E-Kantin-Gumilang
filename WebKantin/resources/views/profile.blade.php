@extends('layouts.admin')

@section('title', 'Profile Settings')
@section('page-title', 'Profile Settings')
@section('page-subtitle', 'Manage your account details and security')

@section('content')
<div class="space-y-6">
    @if (session('status') === 'profile-updated')
        <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700 shadow-sm dark:border-blue-800 dark:bg-blue-950/40 dark:text-blue-300">
            <div class="flex items-center gap-2">
                <i class="fas fa-check-circle"></i>
                <span>Your profile has been updated successfully.</span>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 shadow-sm dark:border-red-800 dark:bg-red-950/40 dark:text-red-300">
            <div class="flex items-start gap-2">
                <i class="fas fa-exclamation-circle mt-0.5"></i>
                <div>
                    <p class="font-semibold">Please correct the following:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
        <section class="admin-panel rounded-2xl p-6 shadow-sm transition-colors duration-300 ease-in-out hover:shadow-md">
            <div class="mb-6 flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-medium uppercase tracking-[0.2em] text-blue-600 dark:text-blue-400">Account</p>
                    <h2 class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">Personal Information</h2>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300">
                    <i class="fas fa-user-edit"></i>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')

                {{-- ═══════════ AVATAR SECTION (BARU) ═══════════ --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 dark:border-slate-700 dark:bg-slate-900/40">
                    <div class="flex flex-col items-center gap-6 sm:flex-row sm:items-start">

                        {{-- Avatar Preview dengan efek glow --}}
                        <div class="relative group shrink-0">


                            @if($user->avatar && Storage::disk('public')->exists($user->avatar))
                                <img id="avatar-preview"
                                     src="{{ asset('storage/' . $user->avatar) }}"
                                     alt="{{ $user->name }}"
                                     class="relative h-28 w-28 rounded-full object-cover">
                                <div id="avatar-placeholder" class="relative h-28 w-28 rounded-full bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center hidden">
                                    <i class="fas fa-user text-white text-3xl"></i>
                                </div>
                            @else
                                <img id="avatar-preview" src="" alt="Preview"
                                     class="relative h-28 w-28 rounded-full object-cover hidden">
                                <div id="avatar-placeholder" class="relative h-28 w-28 rounded-full bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center">
                                    <i class="fas fa-user text-white text-3xl"></i>
                                </div>
                            @endif
                        </div>

                        {{-- Upload Controls --}}
                        <div class="flex-1 w-full space-y-3">
                            <div>
                                <label for="avatar" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">
                                    <i class="fas fa-camera mr-2"></i>Profile Photo
                                </label>
                                <input type="file" name="avatar" id="avatar" accept="image/*"
                                       class="admin-form-input file:mr-4 file:rounded-l-lg file:border-0 file:bg-blue-100 file:py-2.5 file:px-4 file:font-semibold file:text-blue-700 dark:file:bg-slate-700 dark:file:text-blue-400">
                                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                    JPG, PNG, GIF, WEBP (Max 2MB). Foto akan tampil di sidebar & header.
                                </p>
                                @error('avatar')
                                    <p class="mt-2 text-sm text-red-500"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                @enderror
                            </div>

                            @if($user->avatar)
                                <label class="inline-flex items-center gap-2 cursor-pointer text-sm font-medium text-red-600 dark:text-red-400">
                                    <input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300 dark:border-slate-600">
                                    <span><i class="fas fa-trash mr-1"></i> Hapus foto profil</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>
                {{-- ═══════════ END AVATAR SECTION ═══════════ --}}

                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">Full Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="admin-form-input">
                    @error('name')
                        <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">Email Address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="admin-form-input">
                    @error('email')
                        <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-900/50">
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-200">Security note</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Leave the password fields empty if you only want to update your profile information.</p>
                </div>

                <div class="pt-2">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3 font-semibold text-white shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-blue-500 hover:shadow-md dark:bg-blue-500 dark:hover:bg-blue-400">
                        <i class="fas fa-save"></i>
                        Save Profile
                    </button>
                </div>
            </form>
        </section>

        <section class="admin-panel rounded-2xl p-6 shadow-sm transition-colors duration-300 ease-in-out hover:shadow-md">
            <div class="mb-6 flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-medium uppercase tracking-[0.2em] text-blue-600 dark:text-blue-400">Keamanan</p>
                    <h2 class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">Ubah Password</h2>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300">
                    <i class="fas fa-lock"></i>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.password') }}" class="space-y-5">
                @csrf
                @method('PUT')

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

                <div>
                    <label for="current_password" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">Password Saat Ini</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="admin-form-input" required>
                    @error('current_password')
                        <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">Password Baru</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" class="admin-form-input" required minlength="8">
                    @error('password')
                        <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">Konfirmasi Password Baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="admin-form-input" required minlength="8">
                </div>

                <div class="pt-2">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3 font-semibold text-white shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-blue-500 hover:shadow-md dark:bg-blue-500 dark:hover:bg-blue-400">
                        <i class="fas fa-shield-alt"></i>
                        Simpan Password
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>

{{-- ═══ SCRIPT PREVIEW FOTO SEBELUM UPLOAD ═══ --}}
<script>
    document.getElementById('avatar')?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(ev) {
                const preview = document.getElementById('avatar-preview');
                const placeholder = document.getElementById('avatar-placeholder');
                preview.src = ev.target.result;
                preview.classList.remove('hidden');
                if (placeholder) placeholder.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        }
    });
</script>
@endsection
@extends('layouts.admin')

@section('title', 'Manajemen Akun')
@section('page-title', 'Manajemen Akun')
@section('page-subtitle', 'Kelola akun siswa, kantin, dan admin')

@section('content')
<div class="space-y-6 animate-fade-in-up">

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300">
            <i class="fas fa-circle-check mr-2"></i>{{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 dark:border-rose-800 dark:bg-rose-900/30 dark:text-rose-300">
            <i class="fas fa-triangle-exclamation mr-2"></i>{{ session('error') }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @php
                $tabs = [
                    ['label' => 'Semua', 'value' => null],
                    ['label' => 'Siswa', 'value' => 'siswa'],
                    ['label' => 'Kantin', 'value' => 'kantin'],
                    ['label' => 'Admin', 'value' => 'admin'],
                ];
            @endphp
            @foreach ($tabs as $tab)
                <a href="{{ route('admin.users.index', array_filter(['role' => $tab['value'], 'q' => $search ?: null])) }}"
                   class="rounded-lg px-4 py-2 text-xs font-bold uppercase tracking-wider transition
                          {{ $role === $tab['value']
                                ? 'bg-blue-600 text-white shadow'
                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                    {{ $tab['label'] }}
                    @if ($tab['value'] && isset($roleCounts[$tab['value']]))
                        <span class="ml-1 opacity-70">({{ $roleCounts[$tab['value']] }})</span>
                    @endif
                </a>
            @endforeach
        </div>

        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex items-center gap-2">
                @if ($role) <input type="hidden" name="role" value="{{ $role }}"> @endif
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / email"
                       class="admin-form-input w-56">
                <button type="submit" class="rounded-lg bg-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-300 dark:bg-slate-700 dark:text-slate-200">
                    <i class="fas fa-magnifying-glass"></i>
                </button>
            </form>

            <a href="{{ route('admin.users.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-500 to-blue-600 px-5 py-2.5 font-semibold text-white shadow-md transition hover:from-blue-600 hover:to-blue-700">
                <i class="fas fa-user-plus"></i> Akun Baru
            </a>
        </div>
    </div>

    <div class="admin-panel overflow-hidden rounded-2xl shadow-sm">
        @if ($users->isEmpty())
            <div class="p-10 text-center text-slate-500 dark:text-slate-400">
                <i class="fas fa-users-slash mb-3 block text-3xl opacity-50"></i>
                Tidak ada akun yang cocok dengan filter.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900/40 dark:text-slate-300">
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Nama</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Email</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Peran</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Kantin</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Saldo</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Verifikasi</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @foreach ($users as $user)
                            @php
                                $isSelf = $user->id === auth()->id();
                                $roleBadge = match ($user->role) {
                                    'admin' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
                                    'kantin' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300',
                                    default => 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
                                };
                            @endphp
                            <tr class="bg-white text-slate-900 hover:bg-slate-50 dark:bg-slate-900/30 dark:text-white dark:hover:bg-slate-800/40">
                                <td class="px-5 py-4">
                                    <div class="font-semibold">{{ $user->name }}@if ($isSelf)<span class="ml-2 text-[10px] font-bold uppercase text-slate-400">Anda</span>@endif</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">#{{ $user->id }}</div>
                                </td>
                                <td class="px-5 py-4 text-sm">{{ $user->email }}</td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-bold uppercase {{ $roleBadge }}">{{ $user->role }}</span>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-600 dark:text-slate-400">
                                    {{ $user->kantin?->nama ?? '—' }}
                                </td>
                                <td class="px-5 py-4 text-sm font-semibold">
                                    Rp{{ number_format((float) ($user->wallet->available_balance ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-bold
                                        {{ $user->is_active
                                            ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
                                            : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300' }}">
                                        {{ $user->is_active ? 'AKTIF' : 'SUSPEND' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($user->is_verified_human)
                                        <div class="flex flex-col items-start gap-1">
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                                                <i class="fas fa-shield-halved"></i> Terverifikasi (Human)
                                            </span>
                                            @if ($user->hasVerificationPhoto())
                                                <button type="button"
                                                        class="js-verify-photo inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 underline decoration-dotted hover:text-blue-700 dark:text-blue-400"
                                                        data-photo="{{ $user->verificationPhotoUrl() }}"
                                                        data-name="{{ $user->name }}"
                                                        data-time="{{ $user->verified_at?->format('d M Y H:i') }}">
                                                    <i class="fas fa-image"></i> Lihat Foto
                                                </button>
                                            @endif
                                            @if ($user->verified_at)
                                                <span class="text-[10px] text-slate-400">{{ $user->verified_at->format('d M Y H:i') }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">
                                            <i class="fas fa-hourglass-half"></i> Belum Verifikasi
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.users.edit', $user) }}"
                                           class="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-100 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-700">
                                            <i class="fas fa-pen"></i> Edit
                                        </a>

                                        @unless ($isSelf || $user->isPlatformAdmin())
                                            <form method="POST" action="{{ route('admin.users.toggleActive', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1 rounded-lg border px-3 py-2 text-xs font-bold transition
                                                               {{ $user->is_active
                                                                    ? 'border-amber-300 text-amber-700 hover:bg-amber-50 dark:border-amber-800 dark:text-amber-400 dark:hover:bg-amber-900/30'
                                                                    : 'border-emerald-300 text-emerald-700 hover:bg-emerald-50 dark:border-emerald-800 dark:text-emerald-400 dark:hover:bg-emerald-900/30' }}">
                                                    <i class="fas {{ $user->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                                    {{ $user->is_active ? 'Suspend' : 'Aktifkan' }}
                                                </button>
                                            </form>

                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                                  onsubmit="return confirm('Hapus akun ini permanen? Gunakan Suspend bila ingin menyimpan riwayat.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1 rounded-lg border border-rose-300 px-3 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-900/30">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 px-5 py-3 dark:border-slate-700">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Fase 8 — lightbox foto verifikasi wajah --}}
<div id="verify-photo-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/80 p-4">
    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-800">
        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-700">
            <div>
                <p class="text-sm font-bold text-slate-800 dark:text-white">Foto Verifikasi Wajah</p>
                <p id="verify-photo-meta" class="text-xs text-slate-500 dark:text-slate-400"></p>
            </div>
            <button type="button" id="verify-photo-close" class="rounded-lg px-2 py-1 text-slate-500 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <div class="bg-slate-100 p-3 dark:bg-slate-900">
            <img id="verify-photo-img" src="" alt="Foto verifikasi" class="mx-auto max-h-[70vh] rounded-lg object-contain">
        </div>
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('verify-photo-modal');
        const img = document.getElementById('verify-photo-img');
        const meta = document.getElementById('verify-photo-meta');

        function close() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            img.src = '';
        }

        document.querySelectorAll('.js-verify-photo').forEach(function (btn) {
            btn.addEventListener('click', function () {
                img.src = btn.dataset.photo || '';
                meta.textContent = (btn.dataset.name || '') + (btn.dataset.time ? ' • ' + btn.dataset.time : '');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });
        });

        document.getElementById('verify-photo-close').addEventListener('click', close);
        modal.addEventListener('click', function (e) {
            if (e.target === modal) close();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') close();
        });
    })();
</script>
@endsection

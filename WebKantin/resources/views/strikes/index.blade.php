@extends('layouts.admin')

@section('title', 'Strikes')
@section('page-title', 'Strike Management')
@section('page-subtitle', 'Sanksi pelanggaran siswa & kantin (maks ' . $limit . ' strike aktif → akun dibekukan)')

@section('content')
<div class="space-y-6 animate-fade-in-up">

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300">
            <i class="fas fa-circle-check mr-2"></i>{{ session('success') }}
        </div>
    @endif

    {{-- Ringkasan + filter --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600 dark:text-slate-400">
            Strike aktif: <span class="font-bold text-rose-600 dark:text-rose-400">{{ $activeCount }}</span>
            <span class="mx-2 text-slate-300 dark:text-slate-600">|</span>
            Masa berlaku: <span class="font-semibold">{{ $ttlDays }} hari</span>
        </p>

        <div class="flex items-center gap-2">
            @php
                $tabs = [
                    ['label' => 'Semua', 'value' => null],
                    ['label' => 'Siswa', 'value' => 'siswa'],
                    ['label' => 'Kantin', 'value' => 'kantin'],
                ];
            @endphp
            @foreach ($tabs as $tab)
                <a href="{{ route('admin.strikes.index', array_filter(['role' => $tab['value']])) }}"
                   class="rounded-lg px-4 py-2 text-xs font-bold uppercase tracking-wider transition
                          {{ $role === $tab['value']
                                ? 'bg-blue-600 text-white shadow'
                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="admin-panel overflow-hidden rounded-2xl shadow-sm">
        @if ($strikes->isEmpty())
            <div class="p-10 text-center text-slate-500 dark:text-slate-400">
                <i class="fas fa-shield-heart mb-3 block text-3xl opacity-50"></i>
                Tidak ada strike. Semua pengguna bersih.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900/40 dark:text-slate-300">
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Nama</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Peran</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Alasan</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Dibuat</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Berakhir</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @foreach ($strikes as $strike)
                            @php $isActive = $strike->isActive(); @endphp
                            <tr class="bg-white text-slate-900 hover:bg-slate-50 dark:bg-slate-900/30 dark:text-white dark:hover:bg-slate-800/40">
                                <td class="px-5 py-4">
                                    <div class="text-sm font-semibold">{{ $strike->user?->name ?? 'User #' . $strike->user_id }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $strike->user?->email }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-bold
                                        {{ $strike->role === 'kantin'
                                            ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300'
                                            : 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300' }}">
                                        {{ ucfirst($strike->role) }}
                                    </span>
                                </td>
                                <td class="max-w-sm px-5 py-4 text-sm">{{ $strike->reason }}</td>
                                <td class="px-5 py-4 text-xs text-slate-500 dark:text-slate-400">
                                    {{ $strike->created_at?->format('d M Y H:i') }}
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-500 dark:text-slate-400">
                                    {{ $strike->expired_at?->format('d M Y H:i') ?? '—' }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-bold
                                        {{ $isActive
                                            ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300'
                                            : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                        {{ $isActive ? 'AKTIF' : 'KEDALUWARSA' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <form method="POST" action="{{ route('admin.strikes.destroy', $strike->id) }}"
                                          onsubmit="return confirm('Hapus strike ini? Sanksi akan dicabut.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center gap-2 rounded-lg border border-rose-300 px-3 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-900/30">
                                            <i class="fas fa-eraser"></i> Hapus Strike
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 px-5 py-3 dark:border-slate-700">
                {{ $strikes->links() }}
            </div>
        @endif
    </div>

    <p class="text-xs text-slate-500 dark:text-slate-400">
        <i class="fas fa-circle-info mr-1"></i>
        Menghapus strike akan mencabut sanksi. Bila sisa strike aktif turun di bawah {{ $limit }},
        akun pengguna otomatis dapat login kembali.
    </p>
</div>
@endsection

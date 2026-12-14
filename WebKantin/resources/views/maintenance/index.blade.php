@extends('layouts.admin')

@section('title', 'Maintenance & Cleanup')
@section('page-title', 'Maintenance & Cleanup')
@section('page-subtitle', 'Bersihkan gambar yatim agar storage tetap ringan')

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

    @if (session('cleanup_result'))
        @php $cr = session('cleanup_result'); @endphp
        <div class="rounded-xl border px-4 py-3 text-sm font-semibold
                    {{ $cr['dry_run']
                        ? 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-900/30 dark:text-amber-200'
                        : 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' }}">
            <i class="fas fa-broom mr-2"></i>
            {{ $cr['dry_run'] ? 'Pratinjau:' : 'Berhasil menghapus' }}
            {{ $cr['files'] }} file gambar,
            {{ $cr['dry_run'] ? 'akan menghemat' : 'menghemat' }}
            {{ $cr['human'] }} storage.
        </div>
    @endif

    {{-- Ringkasan storage --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800/60">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Gambar yatim (orphan)</p>
                <p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">
                    {{ $totalFiles }} file
                    <span class="text-base font-semibold text-slate-500 dark:text-slate-400">· {{ $totalHuman }}</span>
                </p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    File di folder gambar yang tidak lagi dirujuk database.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('admin.maintenance.run') }}">
                    @csrf
                    <input type="hidden" name="dry_run" value="1">
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-100 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700">
                        <i class="fas fa-eye"></i> Pratinjau
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.maintenance.run') }}"
                      onsubmit="return confirm('Hapus semua file gambar yatim sekarang? Tindakan ini tidak dapat dibatalkan.');">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-bold text-white shadow transition hover:bg-rose-700">
                        <i class="fas fa-broom"></i> Bersihkan Gambar Sampah
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Per folder --}}
    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($folders as $folder)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800/60">
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-blue-100 text-blue-600 dark:bg-blue-900/40 dark:text-blue-300">
                        <i class="fas fa-folder-open"></i>
                    </span>
                    <div>
                        <p class="font-bold text-slate-900 dark:text-white">storage/app/public/{{ $folder['name'] }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $folder['files'] }} file · {{ $folder['human'] }}</p>
                    </div>
                </div>

                <div class="mt-4 flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 text-sm dark:bg-slate-900/50">
                    <span class="font-semibold text-slate-600 dark:text-slate-300">Yatim</span>
                    <span class="font-bold {{ $folder['orphans'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                        {{ $folder['orphans'] }} file ({{ $folder['orphan_human'] }})
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Daftar calon penghapusan --}}
    @if (!empty($details))
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800/60">
            <p class="mb-3 text-sm font-bold text-slate-800 dark:text-white">File yang akan dihapus (maksimal 30 ditampilkan)</p>
            <ul class="space-y-1 text-xs text-slate-600 dark:text-slate-300">
                @foreach ($details as $detail)
                    <li class="flex items-center gap-2">
                        <i class="fas fa-image text-slate-400"></i>
                        <span class="font-mono">{{ $detail }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-sm font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300">
            <i class="fas fa-circle-check mr-2"></i>Tidak ada file yatim. Storage gambar sudah bersih.
        </div>
    @endif

    <p class="text-xs text-slate-500 dark:text-slate-400">
        Bisa juga dijalankan dari terminal:
        <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] dark:bg-slate-700">php artisan storage:cleanup-orphans --dry-run</code>
    </p>
</div>
@endsection

@extends('layouts.admin')

@section('title', 'Manajemen Menu')
@section('page-title', 'Manajemen Menu')
@section('page-subtitle', 'Kelola daftar menu dan informasi kantin')

@section('content')
<div class="space-y-6 animate-fade-in-up">
    {{-- Header: judul kiri, aksi kanan --}}
    <div class="flex flex-wrap items-center justify-between gap-4 animate-fade-in-left">
        <p class="text-sm text-gray-600 dark:text-slate-400">
            Total:
            <span class="text-lg font-bold text-primary-700 dark:text-primary-300">{{ $menus->total() }}</span>
            Menu
        </p>
        <a href="{{ route('menus.create') }}"
           class="inline-flex items-center gap-2 rounded-btn bg-primary-700 px-5 py-2.5 text-sm font-semibold text-white shadow-soft-3d transition duration-200 hover:-translate-y-px hover:bg-primary-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-500/25 dark:bg-primary-600 dark:text-white dark:hover:bg-primary-500">
            <i class="fas fa-plus"></i>
            Tambah Menu
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-medium text-blue-800 dark:border-blue-800/60 dark:bg-blue-900/30 dark:text-blue-200" role="status">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        </div>
    @endif

    {{-- Elevated card: shadow sebagai pemisah, bukan bingkai tebal --}}
    <div class="overflow-hidden rounded-card bg-white shadow-soft-lg ring-1 ring-gray-200/70 transition-colors duration-300 ease-in-out animate-fade-in-up anim-delay-1 dark:bg-slate-900 dark:ring-slate-800">
        @if($menus->count() > 0)
            <div class="overflow-x-auto">
                <table class="ds-table w-full min-w-[1000px]">
                    <thead>
                        <tr>
                            <th class="px-5 py-4">ID</th>
                            <th class="px-5 py-4">Gambar</th>
                            <th class="px-5 py-4">Nama Menu</th>
                            <th class="px-5 py-4">Kantin</th>
                            <th class="px-5 py-4">Harga</th>
                            <th class="px-5 py-4">Deskripsi</th>
                            <th class="px-5 py-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($menus as $menu)
                            <tr class="group">
                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <span class="ds-badge ds-badge-slate px-2.5 py-1 text-xs normal-case tracking-normal">#{{ $menu->id }}</span>
                                </td>
                                <td class="px-5 py-4 align-top">
                                    @if($menu->gambar)
                                        @php($gambarUrl = str_starts_with($menu->gambar, 'http') ? $menu->gambar : asset('storage/' . ltrim($menu->gambar, '/')))
                                        <img src="{{ $gambarUrl }}" alt="{{ $menu->nama_menu }}"
                                             class="h-14 w-auto max-w-[3.5rem] object-contain">
                                    @else
                                        <span class="inline-flex h-14 w-14 items-center justify-center rounded-xl bg-gray-100 text-gray-400 ring-1 ring-inset ring-gray-200 dark:bg-slate-800 dark:text-slate-500 dark:ring-slate-700" aria-label="Tidak ada gambar">
                                            <i class="fas fa-image"></i>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <p class="font-semibold text-gray-900 dark:text-white">{{ $menu->nama_menu }}</p>
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <span class="ds-badge ds-badge-teal px-2.5 py-1 text-[11px] normal-case tracking-normal">
                                        <i class="fas fa-store text-[10px]"></i>
                                        {{ $menu->kantin->nama ?? 'Kantin tidak tersedia' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 align-top font-bold text-gray-900 dark:text-white">
                                    Rp {{ number_format($menu->harga, 0, ',', '.') }}
                                </td>
                                <td class="max-w-xs px-5 py-4 align-top text-sm text-gray-600 dark:text-slate-400">
                                    {{ \Illuminate\Support\Str::limit($menu->deskripsi ?: 'Tidak ada deskripsi', 80) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('menus.edit', $menu) }}"
                                           class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-primary-50 text-primary-700 ring-1 ring-inset ring-primary-100 transition hover:bg-primary-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-primary-900/30 dark:text-primary-300 dark:ring-primary-800/60 dark:hover:bg-primary-900/50"
                                           title="Edit menu" aria-label="Edit {{ $menu->nama_menu }}">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        <form action="{{ route('menus.destroy', $menu) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus menu ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-100 transition hover:bg-rose-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-800/60 dark:hover:bg-rose-900/50"
                                                    title="Hapus menu" aria-label="Hapus {{ $menu->nama_menu }}">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 bg-gray-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                {{ $menus->links() }}
            </div>
        @else
            <div class="py-24 text-center animate-scale-in">
                <div class="mb-6 inline-flex h-24 w-24 items-center justify-center rounded-full bg-gray-100 dark:bg-slate-800/60">
                    <i class="fas fa-utensils text-5xl text-gray-300 dark:text-slate-600"></i>
                </div>
                <h3 class="mb-2 text-xl font-bold text-gray-900 dark:text-white">Belum Ada Menu</h3>
                <p class="mx-auto mb-6 max-w-sm text-gray-600 dark:text-slate-400">Tambahkan menu pertama untuk mulai mengelola katalog kantin.</p>
                <a href="{{ route('menus.create') }}"
                   class="inline-flex items-center gap-2 rounded-btn bg-primary-700 px-5 py-2.5 text-sm font-semibold text-white shadow-soft-3d transition hover:-translate-y-px hover:bg-primary-800 dark:bg-primary-600 dark:hover:bg-primary-500">
                    <i class="fas fa-plus"></i>
                    Tambah Menu
                </a>
            </div>
        @endif
    </div>
</div>
@endsection

@extends('layouts.admin')

@section('title', 'Edit Menu')
@section('page-title', 'Edit Menu')
@section('page-subtitle', 'Perbarui informasi menu kantin')

@section('content')
<div class="mx-auto max-w-3xl space-y-6 animate-fade-in-up">
    <div class="admin-panel rounded-2xl border border-slate-200/80 p-6 shadow-lg shadow-slate-200/40 transition-colors duration-300 dark:border-slate-800 dark:shadow-black/20 sm:p-8">
        <form action="{{ route('menus.update', $menu) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            @if($menu->gambar)
                @php($gambarUrl = str_starts_with($menu->gambar, 'http') ? $menu->gambar : asset('storage/' . ltrim($menu->gambar, '/')))
                <div>
                    <p class="mb-2 text-sm font-semibold text-slate-700 dark:text-slate-300">Gambar Saat Ini</p>
                    <img src="{{ $gambarUrl }}" alt="{{ $menu->nama_menu }}" class="h-32 w-auto max-w-full object-contain">
                </div>
            @endif

            <div>
                <label for="nama_menu" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">Nama Menu</label>
                <input type="text" name="nama_menu" id="nama_menu" value="{{ old('nama_menu', $menu->nama_menu) }}" maxlength="255" required class="admin-form-input" placeholder="Contoh: Nasi Goreng Spesial">
                @error('nama_menu') <p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="harga" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">Harga</label>
                <div class="flex items-center overflow-hidden rounded-xl border border-slate-300 bg-white transition-colors duration-300 focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800/50 dark:focus-within:border-blue-400 dark:focus-within:ring-blue-400/20">
                    <span class="shrink-0 border-r border-slate-200 bg-slate-50 px-4 py-3 font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Rp</span>
                    <input type="number" name="harga" id="harga" value="{{ old('harga', $menu->harga) }}" min="0" step="0.01" required class="w-full border-0 bg-transparent px-4 py-3 text-slate-900 outline-none ring-0 focus:ring-0 dark:text-slate-100" placeholder="25000">
                </div>
                @error('harga') <p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            {{-- Fase 5.4 — stok: kosongkan untuk menu tanpa batas stok --}}
            <div>
                <label for="stok" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">Stok</label>
                <input type="number" name="stok" id="stok" value="{{ old('stok', $menu->stok) }}" min="0" step="1"
                       class="admin-form-input" placeholder="Kosongkan bila tidak dibatasi">
                <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                    Kosongkan (NULL) bila stok tidak dibatasi. Isi angka untuk membatasi penjualan.
                </p>
                @error('stok') <p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="deskripsi" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">Deskripsi</label>
                <textarea name="deskripsi" id="deskripsi" rows="4" class="admin-form-input resize-y" placeholder="Deskripsikan menu">{{ old('deskripsi', $menu->deskripsi) }}</textarea>
                @error('deskripsi') <p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="kantin_id" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">Kantin</label>
                <select name="kantin_id" id="kantin_id" required class="admin-form-input">
                    <option value="">Pilih kantin</option>
                    @foreach($kantins as $kantin)
                        <option value="{{ $kantin->id }}" @selected(old('kantin_id', $menu->kantin_id) == $kantin->id)>{{ $kantin->nama }}</option>
                    @endforeach
                </select>
                @error('kantin_id') <p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="gambar_file" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">Ganti Gambar</label>
                <input type="file" name="gambar_file" id="gambar_file" accept=".jpg,.jpeg,.png,.gif,.webp,image/*" class="admin-form-input file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:font-semibold file:text-slate-700 dark:file:bg-slate-700 dark:file:text-slate-200">
                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">JPG, PNG, GIF, atau WebP. Maksimal 2 MB. Kosongkan jika tidak ingin mengganti gambar.</p>
                @error('gambar_file') <p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="gambar" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">Atau URL Gambar (Opsional)</label>
                <input type="url" name="gambar" id="gambar" value="{{ old('gambar', filter_var($menu->gambar, FILTER_VALIDATE_URL) ? $menu->gambar : '') }}" class="admin-form-input" placeholder="https://example.com/gambar.jpg">
                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Upload gambar baru akan menggantikan URL dan gambar lama.</p>
                @error('gambar') <p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-6 dark:border-slate-700 sm:flex-row sm:justify-end">
                <a href="{{ route('menus.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-3 font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">Batal</a>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:hover:bg-blue-500 dark:focus:ring-offset-slate-900">
                    <i class="fas fa-save"></i>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@extends('layouts.admin')

@section('title', 'Edit Menu')
@section('page-title', 'Edit Menu')
@section('page-subtitle', 'Perbarui informasi menu yang tersedia')

@section('content')
<div class="space-y-6">
    <div class="admin-panel rounded-2xl p-6 shadow-sm transition-colors duration-300 ease-in-out">
        <form action="{{ route('menu.update', $menu->id) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label for="nama" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">Nama Makanan</label>
                <input type="text" name="nama" id="nama" value="{{ $menu->nama }}" required class="admin-form-input">
            </div>

            <div>
                <label for="harga" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">Harga (Rp)</label>
                <input type="number" name="harga" id="harga" value="{{ $menu->harga }}" required class="admin-form-input">
            </div>

            <div>
                <label for="kategori" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">Kategori</label>
                <select name="kategori" id="kategori" required class="admin-form-input">
                    <option value="Makanan" {{ $menu->kategori == 'Makanan' ? 'selected' : '' }}>Makanan Berat</option>
                    <option value="Minuman" {{ $menu->kategori == 'Minuman' ? 'selected' : '' }}>Minuman</option>
                    <option value="Camilan" {{ $menu->kategori == 'Camilan' ? 'selected' : '' }}>Camilan</option>
                </select>
            </div>

            <div class="flex items-center gap-4 pt-2">
                <button type="submit" class="admin-action-btn bg-blue-600 px-5 py-3 font-semibold text-white shadow-sm hover:bg-blue-500 dark:bg-blue-500 dark:hover:bg-blue-400">
                    <i class="fas fa-sync-alt mr-2"></i>Update Perubahan
                </button>
                <a href="{{ route('menu.index') }}" class="text-sm font-medium text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
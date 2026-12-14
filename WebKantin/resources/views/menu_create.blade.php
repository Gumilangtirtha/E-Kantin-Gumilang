@extends('layouts.admin')

@section('title', 'Tambah Menu')
@section('page-title', 'Tambah Menu Baru')
@section('page-subtitle', 'Tambahkan menu baru ke katalog kantin')

@section('content')
<div class="space-y-6">
    <div class="admin-panel rounded-2xl p-6 shadow-sm transition-colors duration-300 ease-in-out">
        <form action="{{ route('menu.store') }}" method="POST" class="space-y-6">
            @csrf

            <div>
                <label for="nama" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">Nama Makanan</label>
                <input type="text" name="nama" id="nama" required placeholder="Contoh: Ayam Geprek" class="admin-form-input">
            </div>

            <div>
                <label for="harga" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">Harga (Rp)</label>
                <input type="number" name="harga" id="harga" required placeholder="Contoh: 15000" class="admin-form-input">
            </div>

            <div>
                <label for="kategori" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400">Kategori</label>
                <select name="kategori" id="kategori" required class="admin-form-input">
                    <option value="Makanan">Makanan Berat</option>
                    <option value="Minuman">Minuman</option>
                    <option value="Camilan">Camilan</option>
                </select>
            </div>

            <div class="flex items-center gap-4 pt-2">
                <button type="submit" class="admin-action-btn bg-blue-600 px-5 py-3 font-semibold text-white shadow-sm hover:bg-blue-500 dark:bg-blue-500 dark:hover:bg-blue-400">
                    <i class="fas fa-save mr-2"></i>Simpan Menu
                </button>
                <a href="{{ route('menu.index') }}" class="text-sm font-medium text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
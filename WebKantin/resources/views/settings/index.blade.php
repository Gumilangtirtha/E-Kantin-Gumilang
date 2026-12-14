@extends('layouts.admin')

@section('title', 'Pengaturan Aplikasi')
@section('page-title', 'Pengaturan Aplikasi')
@section('page-subtitle', 'Kelola identitas, operasional, dan preferensi E-Kantin')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    @if (session('success'))
        <div role="status" class="flex items-center gap-3 rounded-2xl border border-blue-200 bg-blue-50 px-5 py-4 text-sm font-medium text-blue-800 dark:border-blue-800 dark:bg-blue-950/40 dark:text-blue-300">
            <i class="fas fa-circle-check" aria-hidden="true"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">
            <p class="font-semibold">Periksa kembali data yang dimasukkan.</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- BAGIAN 1: IDENTITAS APLIKASI --}}
        <section class="admin-panel overflow-hidden rounded-3xl border border-slate-200/80 shadow-lg shadow-blue-950/5 dark:border-slate-800 dark:shadow-black/20">
            <div class="border-b border-slate-200/80 px-6 py-5 dark:border-slate-800 sm:px-8">
                <div class="flex items-center gap-4">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">
                        <i class="fas fa-image" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Identitas Aplikasi</h2>
                        <p class="mt-1 text-sm text-slate-700 dark:text-slate-300">Atur logo yang digunakan untuk mewakili E-Kantin.</p>
                    </div>
                </div>
            </div>
            <div class="grid gap-6 p-6 sm:grid-cols-[160px_1fr] sm:p-8">
                <div class="flex items-center justify-center">
                    {{-- Logo tampil apa adanya: tanpa kotak/gradient/tepi berwarna --}}
                    <div class="flex min-h-[120px] shrink-0 items-center justify-center">
                        @php($appLogoPath = ltrim((string) ($settings['app_logo'] ?? ''), '/'))
                        @if ($appLogoPath !== '' && Storage::disk('public')->exists($appLogoPath))
                            <img src="{{ asset('storage/' . $appLogoPath) }}"
                                 alt="Logo aplikasi saat ini"
                                 class="max-h-32 w-auto max-w-full object-contain">
                        @else
                            <span class="px-3 text-center text-sm font-semibold text-slate-700 dark:text-slate-300">Belum ada gambar</span>
                        @endif
                    </div>
                </div>
                <div class="flex flex-col justify-center">
                    <label for="app_logo" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">Upload Logo Aplikasi</label>
                    <input id="app_logo" name="app_logo" type="file" accept="image/png,image/jpeg,image/webp" class="admin-form-input dark:bg-slate-900 dark:text-white file:mr-4 file:rounded-xl file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-blue-700 dark:file:bg-blue-950 dark:file:text-blue-300">
                    <p class="mt-2 text-xs text-slate-700 dark:text-slate-300">Format PNG, JPG, atau WEBP. Maksimal 2 MB.</p>
                    @error('app_logo')
                        <p class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        {{-- BAGIAN 3: PREFERENSI UMUM --}}
        <section class="admin-panel overflow-hidden rounded-3xl border border-slate-200/80 shadow-lg shadow-blue-950/5 dark:border-slate-800 dark:shadow-black/20">
            <div class="border-b border-slate-200/80 px-6 py-5 dark:border-slate-800 sm:px-8">
                <div class="flex items-center gap-4">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">
                        <i class="fas fa-sliders" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Preferensi Umum</h2>
                        <p class="mt-1 text-sm text-slate-700 dark:text-slate-300">Nama aplikasi, biaya layanan, dan waktu operasional.</p>
                    </div>
                </div>
            </div>
            <div class="grid gap-5 p-6 sm:grid-cols-2 sm:p-8">
                <div class="sm:col-span-2">
                    <label for="app_name" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">Nama Aplikasi</label>
                    <input id="app_name" name="app_name" type="text" maxlength="255" value="{{ old('app_name', $settings['app_name']) }}" required class="admin-form-input dark:bg-slate-900 dark:text-white" placeholder="E-Kantin">
                    @error('app_name')<p class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="service_fee" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">Biaya Layanan</label>
                    <div class="flex overflow-hidden rounded-xl border border-slate-300 dark:border-slate-700">
                        <span class="flex items-center border-r border-slate-300 bg-slate-100 px-4 py-3 font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Rp</span>
                        <input id="service_fee" name="service_fee" type="number" min="0" step="1" value="{{ old('service_fee', $settings['service_fee']) }}" required class="w-full min-w-0 bg-transparent px-4 py-3 text-slate-900 outline-none dark:bg-slate-900 dark:text-white">
                    </div>
                    @error('service_fee')<p class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>@enderror
                </div>

                <fieldset class="sm:col-span-2">
                    <legend class="mb-3 text-sm font-semibold text-slate-700 dark:text-slate-200">Waktu Operasional</legend>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="canteen_open_time" class="mb-2 block text-xs font-medium text-slate-700 dark:text-slate-300">Waktu Buka</label>
                            <input id="canteen_open_time" name="canteen_open_time" type="time" value="{{ old('canteen_open_time', $settings['canteen_open_time']) }}" required class="admin-form-input dark:bg-slate-900 dark:text-white">
                            @error('canteen_open_time')<p class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="canteen_close_time" class="mb-2 block text-xs font-medium text-slate-700 dark:text-slate-300">Waktu Tutup</label>
                            <input id="canteen_close_time" name="canteen_close_time" type="time" value="{{ old('canteen_close_time', $settings['canteen_close_time']) }}" required class="admin-form-input dark:bg-slate-900 dark:text-white">
                            @error('canteen_close_time')<p class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>
            </div>
        </section>

        {{-- BAGIAN 4: INFORMASI KONTAK & ALAMAT --}}
        <section class="admin-panel overflow-hidden rounded-3xl border border-slate-200/80 shadow-lg shadow-blue-950/5 dark:border-slate-800 dark:shadow-black/20">
            <div class="border-b border-slate-200/80 px-6 py-5 dark:border-slate-800 sm:px-8">
                <div class="flex items-center gap-4">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">
                        <i class="fas fa-address-card" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Informasi Kontak &amp; Alamat</h2>
                        <p class="mt-1 text-sm text-slate-700 dark:text-slate-300">Informasi yang dapat digunakan pelanggan untuk menghubungi kantin.</p>
                    </div>
                </div>
            </div>
            <div class="grid gap-5 p-6 sm:grid-cols-2 sm:p-8">
                <div>
                    <label for="whatsapp_number" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">Nomor WhatsApp</label>
                    <input id="whatsapp_number" name="whatsapp_number" type="tel" maxlength="30" value="{{ old('whatsapp_number', $settings['whatsapp_number']) }}" class="admin-form-input dark:bg-slate-900 dark:text-white" placeholder="08xxxxxxxxxx">
                    @error('whatsapp_number')<p class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="admin_email" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">Email Admin</label>
                    <input id="admin_email" name="admin_email" type="email" maxlength="255" value="{{ old('admin_email', $settings['admin_email']) }}" class="admin-form-input dark:bg-slate-900 dark:text-white" placeholder="admin@ekantin.com">
                    @error('admin_email')<p class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="canteen_address" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">Alamat Kantin</label>
                    <textarea id="canteen_address" name="canteen_address" rows="3" maxlength="2000" class="admin-form-input dark:bg-slate-900 dark:text-white" placeholder="Masukkan alamat kantin">{{ old('canteen_address', $settings['canteen_address']) }}</textarea>
                    @error('canteen_address')<p class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        {{-- BAGIAN 5: FITUR TAMBAHAN --}}
        <section class="admin-panel overflow-hidden rounded-3xl border border-slate-200/80 shadow-lg shadow-blue-950/5 dark:border-slate-800 dark:shadow-black/20">
            <div class="border-b border-slate-200/80 px-6 py-5 dark:border-slate-800 sm:px-8">
                <div class="flex items-center gap-4">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">
                        <i class="fas fa-toggle-on" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Fitur Tambahan</h2>
                        <p class="mt-1 text-sm text-slate-700 dark:text-slate-300">Kontrol status layanan dan penerimaan pesanan.</p>
                    </div>
                </div>
            </div>
            <div class="divide-y divide-slate-200/80 px-6 dark:divide-slate-800 sm:px-8">
                <label for="mode_maintenance" class="flex cursor-pointer items-center justify-between gap-6 py-5">
                    <span>
                        <span class="block text-sm font-semibold text-slate-800 dark:text-slate-100">Mode Maintenance</span>
                        <span class="mt-1 block text-xs text-slate-700 dark:text-slate-300">Tandai layanan sebagai sedang dalam pemeliharaan.</span>
                    </span>
                    <span class="relative inline-flex shrink-0 items-center">
                        <input type="hidden" name="mode_maintenance" value="0">
                        <input id="mode_maintenance" name="mode_maintenance" type="checkbox" value="1" @checked((bool) old('mode_maintenance', $settings['mode_maintenance'])) class="peer sr-only">
                        <span class="h-7 w-12 rounded-full bg-slate-300 transition peer-checked:bg-blue-600 peer-focus-visible:ring-4 peer-focus-visible:ring-blue-500/30 dark:bg-slate-700"></span>
                        <span class="absolute left-1 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                    </span>
                </label>
                <label for="auto_accept_orders" class="flex cursor-pointer items-center justify-between gap-6 py-5">
                    <span>
                        <span class="block text-sm font-semibold text-slate-800 dark:text-slate-100">Terima Pesanan Otomatis</span>
                        <span class="mt-1 block text-xs text-slate-700 dark:text-slate-300">Aktifkan penerimaan pesanan otomatis.</span>
                    </span>
                    <span class="relative inline-flex shrink-0 items-center">
                        <input type="hidden" name="auto_accept_orders" value="0">
                        <input id="auto_accept_orders" name="auto_accept_orders" type="checkbox" value="1" @checked((bool) old('auto_accept_orders', $settings['auto_accept_orders'])) class="peer sr-only">
                        <span class="h-7 w-12 rounded-full bg-slate-300 transition peer-checked:bg-blue-600 peer-focus-visible:ring-4 peer-focus-visible:ring-blue-500/30 dark:bg-slate-700"></span>
                        <span class="absolute left-1 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                    </span>
                </label>
            </div>
        </section>

        {{-- TOMBOL SIMPAN --}}
        <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-700 dark:text-slate-300">Pengaturan disimpan permanen ke database.</p>
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-blue-600 px-6 py-3 font-bold text-white shadow-md transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:bg-blue-500 dark:hover:bg-blue-600 dark:focus:ring-offset-slate-900">
                <i class="fas fa-save" aria-hidden="true"></i>
                Simpan Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection
@extends('layouts.admin')

@section('title', 'Create Kantin')
@section('page-title', 'Create New Kantin')
@section('page-subtitle', 'Add a new canteen store to the system')

@section('content')
<div class="space-y-6 animate-fade-in-up">
    <div class="admin-panel rounded-2xl p-6 shadow-sm transition-colors duration-300 ease-in-out">
        <form action="{{ route('kantins.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div>
                <label for="nama" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400"><i class="fas fa-store mr-2"></i>Kantin Name</label>
                <input type="text" name="nama" id="nama" class="admin-form-input" placeholder="e.g., Kantin Kejujuran" value="{{ old('nama') }}" required>
                @error('nama') <p class="mt-1 text-sm text-pink-500 dark:text-pink-400"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="deskripsi" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400"><i class="fas fa-align-left mr-2"></i>Description</label>
                <textarea name="deskripsi" id="deskripsi" rows="4" class="admin-form-input resize-none" placeholder="Describe this kantin..." required>{{ old('deskripsi') }}</textarea>
                @error('deskripsi') <p class="mt-1 text-sm text-pink-500 dark:text-pink-400"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="jam_buka" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400"><i class="fas fa-clock mr-2"></i>Jam Buka</label>
                    <input type="time" name="jam_buka" id="jam_buka" class="admin-form-input" value="{{ old('jam_buka') }}">
                    @error('jam_buka') <p class="mt-1 text-sm text-pink-500 dark:text-pink-400"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="jam_tutup" class="mb-2 block text-sm font-semibold text-blue-600 dark:text-blue-400"><i class="fas fa-clock mr-2"></i>Jam Tutup</label>
                    <input type="time" name="jam_tutup" id="jam_tutup" class="admin-form-input" value="{{ old('jam_tutup') }}">
                    @error('jam_tutup') <p class="mt-1 text-sm text-pink-500 dark:text-pink-400"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="hari_libur" class="mb-2 block text-sm font-semibold text-amber-600 dark:text-yellow-400"><i class="fas fa-calendar-day mr-2"></i>Hari Libur (contoh: Sabtu, Minggu)</label>
                <input type="text" name="hari_libur" id="hari_libur" class="admin-form-input" placeholder="Sabtu, Minggu" value="{{ old('hari_libur') }}">
                @error('hari_libur') <p class="mt-1 text-sm text-pink-500 dark:text-pink-400"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p> @enderror
            </div>

            {{-- Fase 4.3: aturan finansial & SLA kantin --}}
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 dark:border-emerald-800 dark:bg-emerald-900/20">
                <h3 class="mb-3 text-sm font-bold text-emerald-700 dark:text-emerald-300"><i class="fas fa-coins mr-2"></i>Aturan Finansial & SLA</h3>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="platform_fee_percentage" class="mb-2 block text-sm font-semibold text-emerald-700 dark:text-emerald-300">Komisi Platform (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="platform_fee_percentage" id="platform_fee_percentage"
                               class="admin-form-input" placeholder="5.00"
                               value="{{ old('platform_fee_percentage', config('finance.platform_fee_percentage', 5.0)) }}">
                        @error('platform_fee_percentage') <p class="mt-1 text-sm text-pink-500 dark:text-pink-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="sla_accept_minutes" class="mb-2 block text-sm font-semibold text-emerald-700 dark:text-emerald-300">SLA Konfirmasi (menit)</label>
                        <input type="number" min="1" max="120" name="sla_accept_minutes" id="sla_accept_minutes"
                               class="admin-form-input" placeholder="2" value="{{ old('sla_accept_minutes', 2) }}">
                        @error('sla_accept_minutes') <p class="mt-1 text-sm text-pink-500 dark:text-pink-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="sla_prepare_minutes" class="mb-2 block text-sm font-semibold text-emerald-700 dark:text-emerald-300">SLA Penyiapan (menit)</label>
                        <input type="number" min="1" max="240" name="sla_prepare_minutes" id="sla_prepare_minutes"
                               class="admin-form-input" placeholder="15" value="{{ old('sla_prepare_minutes', 15) }}">
                        @error('sla_prepare_minutes') <p class="mt-1 text-sm text-pink-500 dark:text-pink-400">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div>
                <label for="gambar" class="mb-2 block text-sm font-semibold text-violet-600 dark:text-purple-400"><i class="fas fa-link mr-2"></i>Image URL (Recommended)</label>
                <input type="url" name="gambar" id="gambar" class="admin-form-input" placeholder="https://example.com/image.jpg" value="{{ old('gambar') }}">
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Paste an image URL from Unsplash or any other source</p>
                @error('gambar') <p class="mt-1 text-sm text-pink-500 dark:text-pink-400"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="gambar_file" class="mb-2 block text-sm font-semibold text-pink-600 dark:text-pink-400"><i class="fas fa-upload mr-2"></i>Or Upload File</label>
                <input type="file" name="gambar_file" id="gambar_file" class="admin-form-input file:mr-4 file:rounded-l-lg file:border-0 file:bg-slate-100 file:py-2.5 file:px-4 file:font-semibold file:text-blue-700 dark:file:bg-slate-700 dark:file:text-blue-400" accept="image/*">
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">JPG, PNG, GIF — Max 2MB</p>
                @error('gambar_file') <p class="mt-1 text-sm text-pink-500 dark:text-pink-400"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center gap-4 border-t border-slate-200 pt-6 dark:border-slate-700">
                <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-xl bg-blue-600 px-5 py-3.5 font-semibold text-white shadow-sm transition hover:bg-blue-500 dark:bg-blue-500 dark:hover:bg-blue-400">
                    <i class="fas fa-plus-circle mr-2"></i>Create Kantin
                </button>
                <a href="{{ route('kantins.index') }}" class="admin-action-btn flex-1 px-5 py-3.5 text-center font-semibold transition hover:bg-slate-50 dark:hover:bg-slate-700">
                    <i class="fas fa-arrow-left mr-2"></i>Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

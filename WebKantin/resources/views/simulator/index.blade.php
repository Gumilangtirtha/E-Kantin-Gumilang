@extends('layouts.admin')

@section('title', 'Simulator')
@section('page-title', 'Traffic Simulator')
@section('page-subtitle', 'Banjiri kantin dengan pesanan untuk demo presentasi')

@section('content')
{{-- Gaya tombol ditulis eksplisit: kelas gradien Tailwind bisa "hilang" bila
     stylesheet belum di-build ulang, dan itu membuat teks putih tak terlihat
     di light mode. Gradien di bawah selalu ada. --}}
<style>
    .rush-btn {
        background-color: #f97316;
        background-image: linear-gradient(to right, #f43f5e, #f97316, #f59e0b);
        color: #ffffff !important;
        text-shadow: 0 1px 2px rgba(15, 23, 42, 0.35);
    }
    .rush-btn:hover {
        background-image: linear-gradient(to right, #e11d48, #ea580c, #d97706);
    }
    .rush-btn:disabled {
        opacity: 0.65;
    }
</style>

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

    @if (session('info'))
        <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-semibold text-sky-700 dark:border-sky-800 dark:bg-sky-900/30 dark:text-sky-300">
            <i class="fas fa-circle-info mr-2"></i>{{ session('info') }}
        </div>
    @endif

    {{-- Statistik --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        @php
            $stats = [
                ['label' => 'Siswa aktif', 'value' => $studentCount, 'icon' => 'fas fa-user-graduate'],
                ['label' => 'Kantin buka', 'value' => $kantinCount, 'icon' => 'fas fa-store'],
                ['label' => 'Pesanan PENDING', 'value' => $pendingCount, 'icon' => 'fas fa-hourglass-half'],
                ['label' => 'Pesanan simulasi', 'value' => $simulatedTotal, 'icon' => 'fas fa-flask'],
            ];
        @endphp

        @foreach ($stats as $stat)
            <div class="admin-panel rounded-2xl px-4 py-3 shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    <i class="{{ $stat['icon'] }} mr-1"></i>{{ $stat['label'] }}
                </p>
                <p class="mt-1 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ $stat['value'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Tombol utama --}}
    <div class="admin-panel rounded-2xl p-6 shadow-sm">
        <div class="flex flex-col items-center gap-4 text-center">
            <div>
                <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100">Simulate Rush Hour</h2>
                <p class="mt-1 max-w-xl text-sm text-slate-600 dark:text-slate-400">
                    Membuat <strong>{{ $minOrders }}–{{ $maxOrders }} pesanan PENDING</strong> secara acak dari
                    <strong>3 siswa</strong> dan <strong>2 menu per kantin</strong>.
                    Setiap pesanan melewati <code class="rounded bg-slate-100 px-1 dark:bg-slate-800">holdEscrow()</code>,
                    jadi saldo siswa benar-benar terpotong dan dananya masuk escrow kantin.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.simulator.rushHour') }}" id="rush-form">
                @csrf
                <label class="mb-3 flex cursor-pointer items-center justify-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                    <input type="checkbox" name="topup" value="1" checked
                           class="h-4 w-4 rounded border-slate-300 text-blue-600">
                    Isi saldo 3 siswa demo sampai Rp{{ number_format((int) config('demo.simulator_topup', 1000000), 0, ',', '.') }}
                    (lewat jurnal suspense)
                </label>
                <button type="submit" id="rush-button"
                        class="rush-btn inline-flex items-center gap-3 rounded-2xl px-10 py-5 text-lg font-extrabold text-white shadow-lg transition hover:scale-[1.02] hover:shadow-xl active:scale-[0.99] disabled:cursor-not-allowed">
                    <i class="fas fa-bolt"></i>
                    <span id="rush-label">Simulate Rush Hour</span>
                </button>
            </form>

            <p class="text-xs text-slate-500 dark:text-slate-400">
                Pesanan diberi penanda <span class="font-mono font-bold">[SIMULASI]</span> pada kolom catatan.
                Buka <a class="font-semibold text-blue-600 underline dark:text-blue-400" href="{{ route('kantin.dashboard') }}">Pesanan Kantin</a>
                di tab lain — papan pesanan menyegarkan diri tiap 5 detik.
            </p>
        </div>
    </div>

    {{-- Bersihkan --}}
    <div class="admin-panel rounded-2xl p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                    <i class="fas fa-broom mr-1 text-slate-500"></i> Hapus Data Simulasi
                </h3>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                    Membatalkan <strong>{{ $simulatedPending }}</strong> pesanan simulasi yang masih PENDING,
                    mengembalikan dana siswa lewat jurnal refund, dan memulihkan stok menu.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.simulator.clear') }}"
                  onsubmit="return confirm('Batalkan semua pesanan simulasi dan kembalikan dana siswa?');">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl border border-rose-300 px-5 py-2.5 text-sm font-bold text-rose-600 transition hover:bg-rose-50 disabled:opacity-50 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-900/30"
                        @disabled($simulatedPending === 0)>
                    <i class="fas fa-rotate-left"></i> Bersihkan ({{ $simulatedPending }})
                </button>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('rush-form');
    var button = document.getElementById('rush-button');
    var label = document.getElementById('rush-label');

    if (!form || !button) { return; }

    form.addEventListener('submit', function () {
        button.disabled = true;
        label.textContent = 'Membuat pesanan…';
    });
})();
</script>
@endsection

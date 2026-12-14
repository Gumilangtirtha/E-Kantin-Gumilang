@extends('layouts.admin')

@section('title', 'Transaksi')
@section('page-title', 'Manajemen Pesanan')
@section('page-subtitle', 'Kelola semua pesanan masuk dari aplikasi')

@section('content')
<div class="space-y-6 animate-fade-in-up" data-orders-polling>

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4 animate-fade-in-left">
        <p class="text-sm text-slate-600 dark:text-slate-400">
            Total:
            <span class="text-lg font-bold text-primary-700 dark:text-primary-300">{{ $transaksis->total() }}</span>
            Pesanan
        </p>
        <span class="inline-flex cursor-default items-center gap-2 rounded-full border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-700 shadow-sm dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">
            <i class="fas fa-bolt"></i>
            Pesanan masuk
        </span>
        <button
            id="refresh-orders"
            type="button"
            class="inline-flex items-center gap-2 rounded-btn bg-primary-700 px-4 py-2.5 text-sm font-semibold text-white shadow-soft-3d transition duration-200 hover:-translate-y-px hover:bg-primary-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-500/25"
        >
            <i id="refresh-orders-icon" class="fas fa-rotate"></i>
            Refresh Data
        </button>
    </div>

    <div class="overflow-hidden rounded-card bg-white shadow-soft-lg ring-1 ring-gray-200/70 transition-colors duration-300 ease-in-out animate-fade-in-up anim-delay-1 dark:bg-slate-900 dark:ring-slate-800">
        <div class="flex flex-col gap-3 border-b border-slate-200 p-4 dark:border-slate-800 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="order-search" class="ds-label">
                    Cari Nama Pemesan
                </label>
                <input
                    id="order-search"
                    type="search"
                    autocomplete="off"
                    placeholder="Ketik nama pemesan..."
                    class="ds-field"
                >
            </div>
            <div class="w-full sm:w-56">
                <label for="order-status-filter" class="ds-label">
                    Filter Status
                </label>
                <select
                    id="order-status-filter"
                    class="ds-field"
                >
                    <option value="">Semua Status</option>
                    <option value="PENDING">PENDING</option>
                    <option value="DIKEMAS">DIKEMAS</option>
                    <option value="TRANSIT">TRANSIT</option>
                    <option value="TIBA">TIBA</option>
                    <option value="SELESAI">SELESAI</option>
                    <option value="BATAL">BATAL</option>
                </select>
            </div>
            <p id="order-filter-count" class="pb-2 text-xs text-slate-500 dark:text-slate-400" aria-live="polite">
                Pencarian berlaku pada pesanan di halaman ini.
            </p>
        </div>
        @if($transaksis->count() > 0)
            <div class="w-full overflow-x-auto">
                <table class="w-full min-w-[1320px] table-fixed border-separate border-spacing-0">
                    <colgroup>
                        <col class="w-[5%]">
                        <col class="w-[10%]">
                        <col class="w-[11%]">
                        <col class="w-[13%]">
                        <col class="w-[16%]">
                        <col class="w-[16%]">
                        <col class="w-[9%]">
                        <col class="w-[9%]">
                        <col class="w-[11%]">
                    </colgroup>
                    <thead>
                        <tr class="border-b border-gray-200 bg-gray-50 text-gray-600 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                            <th class="whitespace-nowrap px-4 py-4 text-left align-middle text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-slate-400">ID</th>
                            <th class="whitespace-nowrap px-4 py-4 text-left align-middle text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-slate-400">Tanggal</th>
                            <th class="px-4 py-4 text-left align-middle text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-slate-400">Nama</th>
                            <th class="px-4 py-4 text-left align-middle text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-slate-400">Detail Pesanan</th>
                            <th class="px-4 py-4 text-left align-middle text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-slate-400">Catatan &amp; Pesan</th>
                            <th class="px-4 py-4 text-left align-middle text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-slate-400">Pembayaran</th>
                            <th class="whitespace-nowrap px-4 py-4 text-left align-middle text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-slate-400">Total</th>
                            <th class="whitespace-nowrap px-4 py-4 text-left align-middle text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-slate-400">Status</th>
                            <th class="sticky right-0 z-20 whitespace-nowrap border-l border-gray-200 bg-gray-50 px-4 py-4 text-center align-middle text-xs font-bold uppercase tracking-wider text-gray-500 shadow-[-8px_0_12px_-10px_rgba(15,23,42,0.35)] dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="orders-table-body" class="divide-y divide-gray-200 dark:divide-slate-700">
                        @foreach($transaksis as $transaksi)
                        <tr
                            data-order-row
                            data-order-name="{{ strtolower($transaksi->nama_pemesan ?? '') }}"
                            data-order-status="{{ strtoupper($transaksi->status ?? '') }}"
                            class="group bg-white text-gray-900 transition-colors duration-200 hover:bg-gray-50 dark:bg-slate-900 dark:text-white dark:hover:bg-slate-800/50"
                        >
                                                        <td class="px-4 py-4 align-middle">
                                <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700 ring-1 ring-inset ring-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:ring-slate-700">#{{ $transaksi->id }}</span>
                            </td>
                            <td class="px-4 py-4 align-middle">
                                <div class="flex items-center gap-2 text-slate-700 dark:text-slate-300">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-blue-600 dark:bg-slate-800 dark:text-blue-400">
                                        <i class="fas fa-calendar-alt text-xs"></i>
                                    </div>
                                    <span class="whitespace-nowrap text-sm font-medium">{{ ($transaksi->tanggal ?? $transaksi->created_at)?->format('d M, H:i') ?? '-' }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-4 align-middle">
                                <p class="break-words font-semibold text-slate-800 dark:text-white">{{ $transaksi->nama_pemesan }}</p>
                            </td>
                            <td class="px-4 py-4 align-middle text-sm text-slate-600 dark:text-slate-400">
                                <ul class="space-y-1">
                                    @forelse($transaksi->detail_pesanan ?? [] as $item)
                                        <li class="break-words">{{ $item['nama_menu'] ?? 'Menu' }} x {{ $item['jumlah'] ?? 0 }}</li>
                                    @empty
                                        <li class="text-gray-500 dark:text-slate-400">Tidak ada detail menu</li>
                                    @endforelse
                                </ul>
                            </td>

                            {{-- BAGIAN CATATAN YANG DIPERINDAH MENJADI KOTAK KUNING --}}
                            <td class="px-4 py-4 align-middle">
                                <div class="flex flex-col gap-2">
                                    @if($transaksi->catatan)
                                        <div class="rounded-lg border border-amber-200 bg-amber-50 p-2.5 dark:border-amber-800/60 dark:bg-amber-900/25">
                                            <p class="whitespace-pre-line break-words text-xs font-medium text-amber-900 dark:text-amber-200">{{ $transaksi->catatan }}</p>
                                        </div>
                                    @else
                                        <span class="text-xs italic text-gray-500 dark:text-slate-400">Tidak ada catatan</span>
                                    @endif
                                    @if($transaksi->balasan_admin)
                                        <div class="rounded-lg border border-blue-200 bg-blue-50 p-2.5 dark:border-blue-800/60 dark:bg-blue-900/25">
                                            <p class="break-words text-xs text-blue-900 dark:text-blue-200"><span class="font-bold">Admin:</span> {{ $transaksi->balasan_admin }}</p>
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-4 align-middle">
                                <div class="flex flex-col gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-block max-w-[150px] truncate rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800 dark:border-blue-800 dark:bg-blue-950/40 dark:text-blue-300" title="{{ $transaksi->metode_pembayaran ?: 'Belum dipilih' }}">
                                            {{ $transaksi->metode_pembayaran ?: 'Belum dipilih' }}
                                        </span>
                                        @php
                                            $isPaidBadge = strtoupper((string) $transaksi->payment_status) === 'PAID'
                                                || (bool) $transaksi->pembayaran_terverifikasi;
                                        @endphp
                                        @if($isPaidBadge)
                                            <span class="ds-badge ds-badge-success px-3 py-1.5 text-xs"><i class="fas fa-circle-check"></i>LUNAS</span>
                                        @else
                                            <span class="ds-badge ds-badge-danger px-3 py-1.5 text-xs"><i class="fas fa-circle-exclamation"></i>BELUM BAYAR</span>
                                        @endif
                                    </div>
                                    @php
                                        $metodeRaw = trim((string) $transaksi->metode_pembayaran);
                                        $metodePembayaran = strtoupper($metodeRaw);
                                        $metodeNormalized = strtoupper(preg_replace('/[\s\-_]+/', '', $metodeRaw));
                                        $isCash = $metodePembayaran === 'CASH';
                                        $isQris = $metodePembayaran === 'QRIS';
                                        $isKantinkuPay = str_contains($metodeNormalized, 'KANTINKUPAY');
                                        $isEWallet = $metodePembayaran !== '' && !$isCash && !$isQris && !$isKantinkuPay;
                                        $isManualVerifiable = $isCash || $isQris || $isEWallet;
                                        $verifyLabel = $isQris ? 'QRIS' : ($isCash ? 'Cash' : 'E-Wallet');
                                        $isPaid = strtoupper((string) $transaksi->payment_status) === 'PAID' || (bool) $transaksi->pembayaran_terverifikasi;
                                        $statusUpper = strtoupper((string) $transaksi->status);
                                    @endphp
                                    @if(!$isPaid && $isManualVerifiable && !in_array($statusUpper, ['SELESAI', 'BATAL'], true))
                                        <form method="POST" action="{{ route('transaksis.verifyPayment', $transaksi->id) }}" data-loading-form>
                                            @csrf
                                            <button type="submit" class="inline-flex w-full max-w-[220px] items-center justify-center gap-1.5 rounded-lg bg-emerald-700 px-2.5 py-2 text-xs font-bold text-white shadow-soft-xs transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 disabled:cursor-wait disabled:opacity-60 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400">
                                                <i class="fas fa-money-bill-check"></i>Verifikasi {{ $verifyLabel }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 align-middle font-bold text-slate-900 dark:text-white">
                                Rp {{ number_format($transaksi->total_harga, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-4 align-middle">
                                @php
                                    $statusBadge = match($transaksi->status) {
                                        'PENDING' => ['cls' => 'ds-badge-warning', 'icon' => 'fa-clock'],
                                        'DIKEMAS' => ['cls' => 'ds-badge-info', 'icon' => 'fa-box'],
                                        'TRANSIT' => ['cls' => 'ds-badge-indigo', 'icon' => 'fa-truck'],
                                        'TIBA' => ['cls' => 'ds-badge-sky', 'icon' => 'fa-location-dot'],
                                        'SELESAI' => ['cls' => 'ds-badge-success', 'icon' => 'fa-check-circle'],
                                        'BATAL' => ['cls' => 'ds-badge-danger', 'icon' => 'fa-times-circle'],
                                        default => ['cls' => 'ds-badge-slate', 'icon' => 'fa-circle'],
                                    };
                                @endphp
                                <span class="ds-badge {{ $statusBadge['cls'] }} px-3 py-1.5 text-xs">
                                    <i class="fas {{ $statusBadge['icon'] }}"></i>{{ $transaksi->status }}
                                </span>
                            </td>
                            <td class="sticky right-0 z-10 border-l border-gray-200 bg-white px-4 py-4 align-middle shadow-[-8px_0_12px_-10px_rgba(15,23,42,0.35)] group-hover:bg-gray-50 dark:border-slate-800 dark:bg-slate-900 dark:group-hover:bg-slate-800/50">
                                <div class="flex min-w-[200px] flex-wrap items-center justify-center gap-2">
                                    <a
                                        href="{{ route('transaksis.show', $transaksi->id) }}"
                                        class="inline-flex min-w-max shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 shadow-soft-xs transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-primary-700 dark:hover:bg-slate-700"
                                        aria-label="Buka detail pesanan #{{ $transaksi->id }}"
                                    >
                                        <i class="fas fa-eye"></i>Detail
                                    </a>
                                    @if($transaksi->status == 'PENDING')
                                        @php
                                            $metodeAksiRaw = trim((string) $transaksi->metode_pembayaran);
                                            $metodeAksi = strtoupper($metodeAksiRaw);
                                            $metodeAksiNormalized = strtoupper(preg_replace('/[\s\-_]+/', '', $metodeAksiRaw));
                                            $isCashAksi = $metodeAksi === 'CASH';
                                            $isQrisAksi = $metodeAksi === 'QRIS';
                                            $isKantinkuPayAksi = str_contains($metodeAksiNormalized, 'KANTINKUPAY');
                                            $butuhVerifikasiManual = $metodeAksi !== '' && !$isCashAksi && !$isQrisAksi && !$isKantinkuPayAksi ? true : ($isCashAksi || $isQrisAksi);
                                            $labelVerifikasi = $isQrisAksi ? 'QRIS' : ($isCashAksi ? 'Cash' : 'E-Wallet');
                                        @endphp
                                        @if(!$butuhVerifikasiManual || $transaksi->pembayaran_terverifikasi)
                                        <button
                                            type="button"
                                            data-order-action
                                            data-order-id="{{ $transaksi->id }}"
                                            data-order-status="DIKEMAS"
                                            data-order-name="{{ $transaksi->nama_pemesan }}"
                                            class="inline-flex min-w-max shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:hover:bg-blue-500 dark:focus:ring-offset-slate-900"
                                        >
                                            <i class="fas fa-check"></i>
                                            Kemas Pesanan
                                        </button>
                                        @else
                                        <a
                                            href="{{ route('transaksis.show', $transaksi->id) }}"
                                            class="inline-flex min-w-max shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white shadow-soft-xs transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400"
                                        >
                                            <i class="fas fa-shield-check"></i>Verifikasi {{ $labelVerifikasi }}
                                        </a>
                                        @endif
                                        <button
                                            type="button"
                                            data-order-action
                                            data-order-id="{{ $transaksi->id }}"
                                            data-order-status="BATAL"
                                            data-order-name="{{ $transaksi->nama_pemesan }}"
                                            class="inline-flex min-w-max shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-rose-600 px-3 py-2 text-xs font-semibold text-white shadow-soft-xs transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-500/40 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-rose-600 dark:text-white dark:hover:bg-rose-400"
                                        >
                                            <i class="fas fa-times"></i>
                                            Tolak
                                        </button>
                                    @elseif($transaksi->status == 'DIKEMAS')
                                        <button type="button" data-order-action data-order-id="{{ $transaksi->id }}" data-order-status="TRANSIT" data-order-name="{{ $transaksi->nama_pemesan }}" class="inline-flex min-w-max shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white shadow-soft-xs transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-indigo-600 dark:text-white dark:hover:bg-indigo-400">
                                            <i class="fas fa-truck"></i>Kirim
                                        </button>
                                    @elseif($transaksi->status == 'TRANSIT')
                                        <button type="button" data-order-action data-order-id="{{ $transaksi->id }}" data-order-status="TIBA" data-order-name="{{ $transaksi->nama_pemesan }}" class="inline-flex min-w-max shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-sky-700 px-3 py-2 text-xs font-semibold text-white shadow-soft-xs transition hover:bg-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-500/40 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-sky-500 dark:text-sky-950 dark:hover:bg-sky-400">
                                            <i class="fas fa-location-dot"></i>Tiba
                                        </button>
                                    @elseif($transaksi->status == 'TIBA')
                                        <button type="button" data-order-action data-order-id="{{ $transaksi->id }}" data-order-status="SELESAI" data-order-name="{{ $transaksi->nama_pemesan }}" class="inline-flex min-w-max shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white shadow-soft-xs transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400">
                                            <i class="fas fa-check"></i>Selesaikan
                                        </button>
                                    @else
                                        <span class="text-xs italic text-gray-500 dark:text-slate-400">{{ $transaksi->status == 'SELESAI' ? 'Selesai' : 'Tidak ada aksi' }}</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                        <tr id="orders-no-filter-results" class="hidden">
                            <td colspan="9" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                Tidak ada pesanan yang sesuai dengan pencarian dan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 bg-gray-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                {{ $transaksis->links() }}
            </div>
        @else
            <div class="text-center py-24 animate-scale-in">
                <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-slate-100 dark:bg-slate-800/50 mb-6">
                    <i class="fas fa-receipt text-5xl text-gray-300 dark:text-slate-600"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-800 dark:text-white mb-2">Belum Ada Pesanan</h3>
                <p class="text-slate-600 dark:text-slate-400 mb-6 max-w-sm mx-auto">Pesanan baru dari aplikasi Android akan muncul secara otomatis di sini.</p>
            </div>
        @endif
    </div>
</div>

<div
    id="new-order-toast"
    class="fixed right-4 top-4 z-[11000] hidden w-[min(24rem,calc(100vw-2rem))] items-start gap-3 rounded-2xl border border-blue-200 bg-white p-4 text-slate-900 shadow-2xl dark:border-blue-800 dark:bg-slate-900 dark:text-white"
    role="status"
    aria-live="assertive"
>
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/60 dark:text-blue-300">
        <i class="fas fa-bell"></i>
    </span>
    <span class="min-w-0 flex-1">
        <span class="block text-sm font-bold">Pesanan Baru Masuk!</span>
        <span id="new-order-toast-message" class="mt-1 block text-xs text-slate-600 dark:text-slate-300"></span>
        <span id="new-order-toast-reload" class="mt-1 block text-xs text-slate-500 dark:text-slate-400">Data akan diperbarui otomatis.</span>
    </span>
    <button id="new-order-toast-close" type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white" aria-label="Tutup notifikasi">
        <i class="fas fa-times"></i>
    </button>
</div>
<audio id="new-order-sound" preload="auto">
    <source src="https://actions.google.com/sounds/v1/alarms/beep_short.ogg" type="audio/ogg">
</audio>

<div
    id="order-response-modal"
    class="fixed inset-0 z-[10000] hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
    role="dialog"
    aria-modal="true"
    aria-labelledby="order-response-title"
>
    <div
        class="box-border min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl sm:p-6 dark:border-slate-700 dark:bg-slate-900"
        style="width: min(28rem, calc(100vw - 2rem)); max-width: 28rem; min-width: 0; flex: 0 1 28rem;"
    >
        <div class="mb-5 flex items-start justify-between gap-4">
            <div>
                <h2 id="order-response-title" class="text-lg font-bold text-slate-900 dark:text-white">Konfirmasi Pesanan</h2>
                <p id="order-response-description" class="mt-1 text-sm text-slate-500 dark:text-slate-400"></p>
            </div>
            <button id="order-response-close" type="button" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white" aria-label="Tutup">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <label for="order-admin-reply" class="ds-label mb-2">
            Pesan untuk Pembeli <span class="font-normal text-slate-400">(Opsional)</span>
        </label>
        <textarea
            id="order-admin-reply"
            rows="4"
            maxlength="2000"
            placeholder="Tulis pesan untuk pembeli..."
            class="ds-field box-border block min-w-0 resize-y"
        ></textarea>
        <p id="order-response-error" class="mt-2 hidden text-sm text-red-600 dark:text-red-400" role="alert"></p>

        <div class="mt-6 flex justify-end gap-3">
            <button id="order-response-cancel" type="button" class="rounded-btn border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-soft-xs transition hover:bg-gray-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                Batal
            </button>
            <button id="order-response-submit" type="button" class="rounded-btn bg-primary-700 px-5 py-2.5 text-sm font-semibold text-white shadow-soft-3d transition hover:-translate-y-px hover:bg-primary-800 disabled:cursor-not-allowed disabled:opacity-60">
                Kirim
            </button>
        </div>
    </div>
</div>

<div
    id="order-detail-modal"
    class="fixed inset-0 z-[10000] hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
    role="dialog"
    aria-modal="true"
    aria-labelledby="order-detail-title"
>
    <div class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl sm:p-6 dark:border-slate-700 dark:bg-slate-900">
        <div class="mb-5 flex items-start justify-between gap-4">
            <div>
                <h2 id="order-detail-title" class="text-lg font-bold text-slate-900 dark:text-white">Detail Pesanan</h2>
                <p id="order-detail-id" class="mt-1 text-sm text-slate-500 dark:text-slate-400"></p>
            </div>
            <button id="order-detail-close" type="button" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white" aria-label="Tutup detail pesanan">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="max-h-[55vh] space-y-5 overflow-y-auto pr-1">
            <section class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm dark:border-slate-700 dark:bg-slate-800/70 sm:grid-cols-2">
                <p class="text-slate-600 dark:text-slate-300">Pemesan: <span id="order-detail-customer" class="font-semibold text-slate-900 dark:text-white"></span></p>
                <p class="text-slate-600 dark:text-slate-300">Tanggal: <span id="order-detail-date" class="font-semibold text-slate-900 dark:text-white"></span></p>
                <p class="text-slate-600 dark:text-slate-300">Pembayaran: <span id="order-detail-payment" class="font-semibold text-slate-900 dark:text-white"></span></p>
                <p class="text-slate-600 dark:text-slate-300">Status: <span id="order-detail-status" class="font-semibold text-slate-900 dark:text-white"></span></p>
            </section>
            <section>
                <h3 class="mb-2 text-sm font-semibold text-slate-700 dark:text-slate-200">Menu Dipesan</h3>
                <ul id="order-detail-items" class="space-y-2"></ul>
            </section>
            <div class="flex items-center justify-between border-t border-slate-200 pt-3 dark:border-slate-700">
                <span class="font-semibold text-slate-700 dark:text-slate-200">Total Harga</span>
                <span id="order-detail-total" class="font-bold text-slate-900 dark:text-white"></span>
            </div>
            <section>
                <h3 class="mb-1 text-sm font-semibold text-slate-700 dark:text-slate-200">Catatan Pembeli</h3>
                <p id="order-detail-note" class="whitespace-pre-line break-words rounded-xl bg-slate-50 p-3 text-sm text-slate-600 dark:bg-slate-800 dark:text-slate-300"></p>
            </section>
            <section>
                <h3 class="mb-1 text-sm font-semibold text-slate-700 dark:text-slate-200">Pesan Admin</h3>
                <p id="order-detail-reply" class="whitespace-pre-line break-words rounded-xl bg-blue-50 p-3 text-sm text-blue-800 dark:bg-blue-950/40 dark:text-blue-200"></p>
            </section>
        </div>
    </div>
</div>

<script>
    (() => {
        const modal = document.getElementById('order-response-modal');
        const description = document.getElementById('order-response-description');
        const replyInput = document.getElementById('order-admin-reply');
        const errorMessage = document.getElementById('order-response-error');
        const submitButton = document.getElementById('order-response-submit');
        let selectedOrder = null;
        const statusActions = {
            DIKEMAS: {
                action: 'mengemas',
                button: 'Kemas Pesanan',
                classes: ['bg-blue-600', 'hover:bg-blue-700', 'dark:bg-blue-500', 'dark:text-white']
            },
            TRANSIT: {
                action: 'mengirim',
                button: 'Kirim Pesanan',
                classes: ['bg-indigo-600', 'hover:bg-indigo-700', 'dark:bg-indigo-500', 'dark:text-white']
            },
            TIBA: {
                action: 'menandai pesanan tiba',
                button: 'Tandai Tiba',
                classes: ['bg-sky-700', 'hover:bg-sky-800', 'dark:bg-sky-500', 'dark:text-sky-950']
            },
            SELESAI: {
                action: 'menyelesaikan',
                button: 'Selesaikan Pesanan',
                classes: ['bg-emerald-700', 'hover:bg-emerald-800', 'dark:bg-emerald-500', 'dark:text-emerald-950']
            },
            BATAL: {
                action: 'menolak',
                button: 'Tolak Pesanan',
                classes: ['bg-red-600', 'hover:bg-red-700', 'dark:hover:bg-red-500']
            }
        };
        const buttonColorClasses = [
            'bg-blue-600', 'hover:bg-blue-700', 'dark:bg-blue-500', 'dark:text-white',
            'bg-indigo-600', 'hover:bg-indigo-700', 'dark:bg-indigo-500',
            'bg-sky-700', 'hover:bg-sky-800', 'dark:bg-sky-500', 'dark:text-sky-950',
            'bg-emerald-700', 'hover:bg-emerald-800', 'dark:bg-emerald-500', 'dark:text-emerald-950',
            'bg-rose-600', 'hover:bg-rose-700', 'dark:bg-rose-500', 'dark:text-rose-950',
            ...Object.values(statusActions).flatMap(({ classes }) => classes)
        ];

        if (!modal || !description || !replyInput || !errorMessage || !submitButton) return;

        const closeModal = () => {
            if (submitButton.disabled) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            selectedOrder = null;
        };

        document.querySelectorAll('[data-order-action]').forEach((button) => {
            button.addEventListener('click', () => {
                selectedOrder = {
                    id: button.dataset.orderId,
                    status: button.dataset.orderStatus
                };
                const action = statusActions[selectedOrder.status];
                if (!action) return;
                description.textContent = `Anda akan ${action.action} pesanan #${selectedOrder.id} dari ${button.dataset.orderName}.`;
                replyInput.value = '';
                errorMessage.textContent = '';
                errorMessage.classList.add('hidden');
                submitButton.textContent = action.button;
                submitButton.classList.remove(...buttonColorClasses);
                submitButton.classList.add(...action.classes);
                submitButton.disabled = false;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                replyInput.focus();
            });
        });

        document.getElementById('order-response-close')?.addEventListener('click', closeModal);
        document.getElementById('order-response-cancel')?.addEventListener('click', closeModal);
        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeModal();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
        });

        const detailModal = document.getElementById('order-detail-modal');
        const detailItems = document.getElementById('order-detail-items');
        const detailOrderId = document.getElementById('order-detail-id');
        const detailCustomer = document.getElementById('order-detail-customer');
        const detailDate = document.getElementById('order-detail-date');
        const detailPayment = document.getElementById('order-detail-payment');
        const detailStatus = document.getElementById('order-detail-status');
        const detailTotal = document.getElementById('order-detail-total');
        const detailNote = document.getElementById('order-detail-note');
        const detailReply = document.getElementById('order-detail-reply');
        const formatCurrency = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        });

        const closeDetailModal = () => {
            detailModal?.classList.add('hidden');
            detailModal?.classList.remove('flex');
        };

        document.querySelectorAll('[data-order-detail]').forEach((button) => {
            button.addEventListener('click', () => {
                if (!detailModal || !detailItems || !detailOrderId || !detailCustomer || !detailDate || !detailPayment || !detailStatus || !detailTotal || !detailNote || !detailReply) return;

                let items;
                try {
                    items = JSON.parse(button.dataset.orderItems || '[]');
                } catch (error) {
                    console.error('Gagal membaca detail pesanan.', error);
                    items = [];
                }

                detailOrderId.textContent = `Pesanan #${button.dataset.orderId}`;
                detailCustomer.textContent = button.dataset.orderCustomer || '-';
                detailDate.textContent = button.dataset.orderDate || '-';
                detailPayment.textContent = button.dataset.orderPayment || 'Belum dipilih';
                detailStatus.textContent = button.dataset.orderStatus || '-';
                detailItems.replaceChildren();
                if (Array.isArray(items) && items.length > 0) {
                    items.forEach((item) => {
                        const row = document.createElement('li');
                        row.className = 'flex items-start justify-between gap-4 rounded-xl bg-slate-50 p-3 text-sm dark:bg-slate-800';

                        const name = document.createElement('span');
                        name.className = 'flex flex-col gap-1 font-medium text-slate-800 dark:text-slate-100';
                        const title = document.createElement('span');
                        title.textContent = `${item.nama_menu || 'Menu'} × ${item.jumlah || 0}`;
                        name.append(title);
                        if (Array.isArray(item.tambahan) && item.tambahan.length > 0) {
                            const extras = document.createElement('span');
                            extras.className = 'text-xs font-normal text-slate-500 dark:text-slate-400';
                            extras.textContent = `Tambahan: ${item.tambahan.map((extra) => extra.nama || extra.name || 'Tambahan').join(', ')}`;
                            name.append(extras);
                        }

                        const price = document.createElement('span');
                        price.className = 'shrink-0 text-slate-600 dark:text-slate-300';
                        price.textContent = formatCurrency.format(Number(item.harga || 0) * Number(item.jumlah || 0));
                        row.append(name, price);
                        detailItems.append(row);
                    });
                } else {
                    const empty = document.createElement('li');
                    empty.className = 'rounded-xl bg-slate-50 p-3 text-sm text-slate-500 dark:bg-slate-800 dark:text-slate-400';
                    empty.textContent = 'Tidak ada detail menu.';
                    detailItems.append(empty);
                }

                detailTotal.textContent = formatCurrency.format(Number(button.dataset.orderTotal || 0));
                detailNote.textContent = button.dataset.orderNote?.trim() || 'Tidak ada catatan pembeli.';
                detailReply.textContent = button.dataset.orderReply?.trim() || 'Belum ada pesan admin.';
                detailModal.classList.remove('hidden');
                detailModal.classList.add('flex');
            });
        });
        document.getElementById('order-detail-close')?.addEventListener('click', closeDetailModal);
        detailModal?.addEventListener('click', (event) => {
            if (event.target === detailModal) closeDetailModal();
        });

        submitButton.addEventListener('click', async () => {
            if (!selectedOrder) return;

            submitButton.disabled = true;
            submitButton.textContent = 'Mengirim...';
            errorMessage.textContent = '';
            errorMessage.classList.add('hidden');

            try {
                const response = await fetch(`/api/orders/${encodeURIComponent(selectedOrder.id)}/status`, {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? ''
                    },
                    body: JSON.stringify({
                        status: selectedOrder.status,
                        balasan_admin: replyInput.value.trim() || null
                    })
                });

                const result = await response.json().catch(() => null);
                if (!response.ok || result?.status !== 'success') {
                    const validationMessage = result?.errors
                        ? Object.values(result.errors).flat().join(' ')
                        : null;
                    throw new Error(validationMessage || result?.message || 'Gagal memperbarui pesanan.');
                }

                window.location.reload();
            } catch (error) {
                errorMessage.textContent = error.message || 'Terjadi kesalahan saat mengirim balasan.';
                errorMessage.classList.remove('hidden');
                submitButton.disabled = false;
                submitButton.textContent = statusActions[selectedOrder.status]?.button || 'Kirim';
            }
        });
    })();
</script>
<script>
    (() => {
        const searchInput = document.getElementById('order-search');
        const statusFilter = document.getElementById('order-status-filter');
        const tableBody = document.getElementById('orders-table-body');
        const noFilterResults = document.getElementById('orders-no-filter-results');
        const filterCount = document.getElementById('order-filter-count');
        const refreshButton = document.getElementById('refresh-orders');
        const refreshIcon = document.getElementById('refresh-orders-icon');
        const toast = document.getElementById('new-order-toast');
        const toastMessage = document.getElementById('new-order-toast-message');
        const toastReload = document.getElementById('new-order-toast-reload');
        const toastClose = document.getElementById('new-order-toast-close');
        const sound = document.getElementById('new-order-sound');

        document.querySelectorAll('form[data-loading-form]').forEach((form) => {
            form.addEventListener('submit', () => {
                const button = form.querySelector('button[type="submit"], button:not([type])');
                if (!button) return;
                button.disabled = true;
                button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Memproses...';
            });
        });

        const rows = tableBody
            ? Array.from(tableBody.querySelectorAll('[data-order-row]'))
            : [];
        let pendingCount = null;
        let latestOrderId = null;
        let latestPendingOrderId = null;
        let pollInProgress = false;
        let reloadScheduled = false;
        let soundUnlocked = false;
        let soundUnlocking = false;

        const unlockNotificationSound = () => {
            if (!sound || soundUnlocked || soundUnlocking) return;
            soundUnlocking = true;
            sound.muted = true;
            sound.play()
                .then(() => {
                    sound.pause();
                    sound.currentTime = 0;
                    sound.muted = false;
                    soundUnlocked = true;
                    soundUnlocking = false;
                    document.removeEventListener('pointerdown', unlockNotificationSound);
                    document.removeEventListener('keydown', unlockNotificationSound);
                })
                .catch((error) => {
                    sound.muted = false;
                    soundUnlocking = false;
                    console.warn('Suara notifikasi belum dapat diaktifkan.', error);
                });
        };

        document.addEventListener('pointerdown', unlockNotificationSound);
        document.addEventListener('keydown', unlockNotificationSound);

        const applyFilters = () => {
            const nameQuery = searchInput?.value.trim().toLocaleLowerCase('id-ID') ?? '';
            const selectedStatus = statusFilter?.value ?? '';
            let visibleCount = 0;

            rows.forEach((row) => {
                const matchesName = (row.dataset.orderName ?? '')
                    .toLocaleLowerCase('id-ID')
                    .includes(nameQuery);
                const matchesStatus = !selectedStatus ||
                    row.dataset.orderStatus === selectedStatus;
                const isVisible = matchesName && matchesStatus;
                row.classList.toggle('hidden', !isVisible);
                if (isVisible) visibleCount += 1;
            });

            noFilterResults?.classList.toggle(
                'hidden',
                visibleCount > 0 || rows.length === 0
            );
            if (filterCount) {
                filterCount.textContent = rows.length > 0
                    ? `${visibleCount} dari ${rows.length} pesanan pada halaman ini`
                    : 'Tidak ada pesanan pada halaman ini.';
            }
        };

        searchInput?.addEventListener('input', applyFilters);
        statusFilter?.addEventListener('change', applyFilters);
        applyFilters();

        refreshButton?.addEventListener('click', () => {
            if (refreshIcon) refreshIcon.classList.add('fa-spin');
            refreshButton.disabled = true;
            window.location.reload();
        });

        toastClose?.addEventListener('click', () => {
            toast?.classList.add('hidden');
            toast?.classList.remove('flex');
        });

        const scheduleReload = () => {
            if (reloadScheduled) return;
            reloadScheduled = true;
            let secondsLeft = 3;
            if (toastReload) {
                toastReload.textContent = `Data diperbarui dalam ${secondsLeft} detik...`;
            }

            const countdown = window.setInterval(() => {
                const confirmationModal = document.getElementById('order-response-modal');
                const hasOpenAction = confirmationModal &&
                    !confirmationModal.classList.contains('hidden');
                const hasDraftReply = document.getElementById('order-admin-reply')?.value.trim();

                if (hasOpenAction || hasDraftReply) {
                    if (toastReload) {
                        toastReload.textContent = 'Tutup atau selesaikan dialog pesanan untuk memperbarui data.';
                    }
                    return;
                }

                secondsLeft -= 1;
                if (secondsLeft > 0) {
                    if (toastReload) {
                        toastReload.textContent = `Data diperbarui dalam ${secondsLeft} detik...`;
                    }
                    return;
                }

                window.clearInterval(countdown);
                window.location.reload();
            }, 1000);
        };

        const showNewOrderNotification = (data) => {
            if (toastMessage) {
                toastMessage.textContent = data.message ||
                    `Pesanan #${data.latest_pending_order_id ?? data.latest_order_id ?? data.last_id} menunggu diproses.`;
            }
            toast?.classList.remove('hidden');
            toast?.classList.add('flex');
            scheduleReload();

            if (sound && soundUnlocked) {
                sound.currentTime = 0;
                sound.play().catch((error) => {
                    console.warn('Suara notifikasi tidak dapat diputar sebelum ada interaksi pengguna.', error);
                });
            } else if (toastReload) {
                toastReload.textContent = 'Suara aktif setelah interaksi dengan halaman. Data diperbarui otomatis.';
            }
        };

        const checkForNewOrders = async () => {
            if (pollInProgress || document.visibilityState === 'hidden') return;
            pollInProgress = true;

            try {
                const response = await fetch(@json(url('/api/check-new-orders')), {
                    method: 'GET',
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                    credentials: 'same-origin'
                });
                if (!response.ok) {
                    throw new Error(`Polling pesanan gagal (HTTP ${response.status}).`);
                }

                const data = await response.json();
                const nextPendingCount = Number(data.pending_count);
                const nextLatestOrderId = Number(data.latest_order_id ?? data.last_id ?? 0);
                const nextLatestPendingOrderId = Number(data.latest_pending_order_id ?? 0);
                if (
                    !Number.isFinite(nextPendingCount) ||
                    !Number.isFinite(nextLatestOrderId) ||
                    !Number.isFinite(nextLatestPendingOrderId)
                ) {
                    throw new Error('Respons polling pesanan memiliki format yang tidak valid.');
                }

                if (
                    pendingCount === null ||
                    latestOrderId === null ||
                    latestPendingOrderId === null
                ) {
                    pendingCount = nextPendingCount;
                    latestOrderId = nextLatestOrderId;
                    latestPendingOrderId = nextLatestPendingOrderId;
                    return;
                }

                const hasNewPendingOrder =
                    nextPendingCount > pendingCount ||
                    nextLatestPendingOrderId > latestPendingOrderId;

                pendingCount = nextPendingCount;
                latestOrderId = nextLatestOrderId;
                latestPendingOrderId = nextLatestPendingOrderId;
                if (hasNewPendingOrder) {
                    await showNewOrderNotification(data);
                }
            } catch (error) {
                console.error('Pemeriksaan pesanan baru gagal.', error);
            } finally {
                pollInProgress = false;
            }
        };

        checkForNewOrders();
        window.setInterval(checkForNewOrders, 5000);
    })();
</script>
@endsection
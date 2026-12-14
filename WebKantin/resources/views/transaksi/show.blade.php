@extends('layouts.admin')

@section('title', 'Detail Pesanan #'.$transaksi->id)
@section('page-title', 'Detail Pesanan')
@section('page-subtitle', 'Informasi transaksi, pembayaran, dan progres pesanan')

@section('content')
@php
    $status = strtoupper((string) $transaksi->status);
    $timeline = [
        'PENDING' => 'Pesanan diterima',
        'DIKEMAS' => 'Sedang dikemas',
        'TRANSIT' => 'Dalam perjalanan',
        'TIBA' => 'Pesanan tiba',
        'SELESAI' => 'Pesanan selesai',
    ];
    $timelineKeys = array_keys($timeline);
    $currentStep = array_search($status, $timelineKeys, true);
    $isCancelled = $status === 'BATAL';
    $metodeRaw = trim((string) $transaksi->metode_pembayaran);
    $metodePembayaran = strtoupper($metodeRaw);
    $metodeNormalized = strtoupper(preg_replace('/[\s\-_]+/', '', $metodeRaw));
    $isCash = $metodePembayaran === 'CASH';
    $isQris = $metodePembayaran === 'QRIS';
    $isKantinkuPay = str_contains($metodeNormalized, 'KANTINKUPAY');
    // E-Wallet manual: bukan Cash, bukan QRIS, bukan KantinkuPay (mis. ShopeePay, GoPay, OVO, DANA)
    $isEWallet = $metodePembayaran !== '' && !$isCash && !$isQris && !$isKantinkuPay;
    $isManualVerifiable = $isCash || $isQris || $isEWallet;
    $verifyLabel = match (true) {
        $isQris => 'Pembayaran QRIS',
        $isCash => 'Uang Cash',
        $isEWallet => 'E-Wallet',
        default => 'Pembayaran',
    };
@endphp

<div class="mx-auto max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-sm text-slate-500 dark:text-slate-400">Nomor Pesanan</p>
            <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white">#{{ $transaksi->id }}</h2>
        </div>
        <a href="{{ route('transaksis.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i>Kembali ke Daftar
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm font-medium text-blue-800 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->has('cancel'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300" role="alert">{{ $errors->first('cancel') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(18rem,0.8fr)]">
        <!-- KIRI: Detail Menu & Pembayaran -->
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Informasi Pelanggan</h3>
                        <p class="mt-4 text-xl font-bold text-slate-900 dark:text-white">{{ $transaksi->nama_pemesan ?: $transaksi->nama_siswa }}</p>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Dibuat pada {{ ($transaksi->tanggal ?? $transaksi->created_at)?->format('d M Y, H:i') ?? 'Tidak diketahui' }}</p>
                    </div>
                    {{-- PERBAIKAN BADGE STATUS (KONTRAS DI DARK MODE) --}}
                    @php
                        $headerStatusClass = match($status) {
                            'PENDING' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-900/40 dark:text-amber-200 dark:border-amber-700',
                            'DIKEMAS' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-900/40 dark:text-blue-200 dark:border-blue-700',
                            'TRANSIT', 'TIBA' => 'bg-violet-50 text-violet-800 border-violet-200 dark:bg-violet-900/40 dark:text-violet-200 dark:border-violet-700',
                            'SELESAI', 'COMPLETED' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-900/40 dark:text-blue-200 dark:border-blue-700',
                            'BATAL', 'CANCELLED' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-900/40 dark:text-rose-200 dark:border-rose-700',
                            default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700',
                        };
                    @endphp
                    <span class="rounded-full border px-3 py-1.5 text-xs font-bold {{ $headerStatusClass }}">
                        {{ $status }}
                    </span>
                </div>
            </section>

            @php
                $alamatPengiriman = trim((string) ($transaksi->alamat_pengiriman ?? $transaksi->alamat ?? ''));
                $penerimaNama = trim((string) ($transaksi->penerima_nama ?? ''));
                $penerimaHp = trim((string) ($transaksi->penerima_hp ?? ''));
                $isDeliveryOrder = $alamatPengiriman !== '' || $penerimaNama !== '' || $penerimaHp !== '';
            @endphp
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                        <i class="fas {{ $isDeliveryOrder ? 'fa-location-dot' : 'fa-store' }}"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Informasi Pengiriman</h3>
                </div>

                @if($isDeliveryOrder)
                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/60">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nama Penerima</p>
                            <p class="mt-2 text-sm font-semibold text-slate-900 dark:text-white">{{ $penerimaNama !== '' ? $penerimaNama : '-' }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/60">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">No. HP</p>
                            <p class="mt-2 text-sm font-semibold text-slate-900 dark:text-white">{{ $penerimaHp !== '' ? $penerimaHp : '-' }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2 dark:border-slate-700 dark:bg-slate-800/60">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Alamat Lengkap</p>
                            <p class="mt-2 whitespace-pre-wrap text-sm font-medium text-slate-700 dark:text-slate-200">{{ $alamatPengiriman !== '' ? $alamatPengiriman : '-' }}</p>
                        </div>
                    </div>
                @else
                    <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-4 text-sm font-medium text-slate-700 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                        <i class="fas fa-bag-shopping mr-2 text-blue-600 dark:text-blue-300"></i>
                        Pesanan diambil sendiri di Kantin.
                    </div>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Rincian Menu</h3>
                <div class="mt-4 divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($transaksi->detail_pesanan ?? [] as $item)
                        <div class="flex items-start justify-between gap-4 py-4">
                            <div>
                                <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $item['nama_menu'] ?? 'Menu' }}</p>
                                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $item['jumlah'] ?? 0 }} × Rp {{ number_format((float) ($item['harga'] ?? 0), 0, ',', '.') }}</p>
                            </div>
                            <p class="whitespace-nowrap font-semibold text-slate-900 dark:text-white">Rp {{ number_format((float) ($item['harga'] ?? 0) * (int) ($item['jumlah'] ?? 0), 0, ',', '.') }}</p>
                        </div>
                    @empty
                        <div class="py-4 text-sm text-slate-500 dark:text-slate-400">{{ $transaksi->menu_pesanan ?: 'Rincian menu tidak tersedia.' }} × {{ $transaksi->jumlah }}</div>
                    @endforelse
                </div>
                <div class="mt-2 flex justify-between border-t border-slate-200 pt-4 text-lg font-extrabold dark:border-slate-700">
                    <span class="text-slate-700 dark:text-slate-200">Total Harga</span>
                    <span class="text-blue-700 dark:text-blue-300">Rp {{ number_format((float) $transaksi->total_harga, 0, ',', '.') }}</span>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Informasi Pembayaran</h3>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Metode Pembayaran</p>
                        <p class="mt-1 font-bold text-slate-900 dark:text-white">{{ $transaksi->metode_pembayaran ?: 'Belum dipilih' }}</p>
                    </div>
                    <span class="rounded-full border px-3 py-1.5 text-xs font-bold
                        {{ strtoupper((string) $transaksi->payment_status) === 'PAID' || (bool) $transaksi->pembayaran_terverifikasi
                            ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-800/60'
                            : 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-300 dark:border-rose-800/60' }}">
                        {{ strtoupper((string) $transaksi->payment_status) === 'PAID' ? 'LUNAS / TERVERIFIKASI' : 'BELUM LUNAS / BELUM TERVERIFIKASI' }}
                    </span>
                </div>
                @php
                    $isPaid = strtoupper((string) $transaksi->payment_status) === 'PAID' || (bool) $transaksi->pembayaran_terverifikasi;
                    $showVerifyButton = $isManualVerifiable && !$isPaid && !in_array($status, ['SELESAI', 'BATAL'], true);
                    $showEWalletVerify = $isEWallet && $showVerifyButton;
                @endphp
                @if($showVerifyButton)
                    <form method="POST" action="{{ route('transaksis.verifyPayment', $transaksi->id) }}" class="mt-5" data-loading-form>
                        @csrf
                        <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white shadow-soft transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:ring-offset-2 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400 dark:focus:ring-offset-slate-900">
                            <i class="fas fa-shield-check mr-2"></i>Verifikasi {{ $showEWalletVerify ? 'E-Wallet' : $verifyLabel }}
                        </button>
                    </form>
                @endif
            </section>

            @if(($transaksi->cancel_status ?? 'none') === 'requested')
            <section class="rounded-2xl border border-amber-300 bg-amber-50 p-6 shadow-sm dark:border-amber-800 dark:bg-amber-950/30">
                <h3 class="text-lg font-bold text-amber-900 dark:text-amber-200"><i class="fas fa-triangle-exclamation mr-2"></i>Pengajuan Pembatalan Pesanan</h3>
                <p class="mt-2 text-sm text-amber-800 dark:text-amber-300">Pelanggan mengajukan pembatalan pesanan ini.</p>
                <div class="mt-4 rounded-xl border border-amber-200 bg-white/70 p-4 dark:border-amber-900 dark:bg-slate-900/40">
                    <p class="text-xs font-bold uppercase tracking-wide text-amber-700 dark:text-amber-400">Alasan Pelanggan</p>
                    <p class="mt-2 whitespace-pre-wrap text-sm font-medium text-slate-800 dark:text-slate-100">{{ $transaksi->cancel_reason ?: 'Tidak ada alasan.' }}</p>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <form method="POST" action="{{ route('transaksis.cancelApprove', $transaksi->id) }}" data-loading-form>
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-700 transition-colors"><i class="fas fa-check mr-2"></i>Setujui Pembatalan</button>
                    </form>
                    <form method="POST" action="{{ route('transaksis.cancelReject', $transaksi->id) }}" data-loading-form>
                        @csrf
                        <button type="submit" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 transition-colors"><i class="fas fa-xmark mr-2"></i>Tolak Pembatalan</button>
                    </form>
                </div>
            </section>
            @endif

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Catatan & Balasan</h3>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/50 dark:bg-amber-950/30">
                        <p class="text-xs font-bold uppercase tracking-wide text-amber-700 dark:text-amber-400"><i class="fas fa-note-sticky mr-1"></i>Catatan Pembeli</p>
                        <p class="mt-2 whitespace-pre-wrap text-sm font-medium text-amber-900 dark:text-amber-200">{{ $transaksi->catatan ?: 'Tidak ada catatan.' }}</p>
                    </div>

                    <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-slate-700 dark:bg-slate-800">
                        <p class="text-xs font-bold uppercase tracking-wide text-blue-700 dark:text-blue-400"><i class="fas fa-reply mr-1"></i>Pesan Admin Saat Ini</p>
                        <p class="mt-2 whitespace-pre-wrap text-sm font-medium text-slate-800 dark:text-white">{{ $transaksi->balasan_admin ?: 'Belum ada balasan.' }}</p>
                    </div>
                </div>

                @if($status !== 'BATAL')
                    <form method="POST" action="{{ route('transaksis.adminReply', $transaksi->id) }}" class="mt-5 space-y-3">
                        @csrf
                        @method('PATCH')
                        <label for="balasan_admin" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Tulis Balasan Baru</label>
                        <textarea id="balasan_admin" name="balasan_admin" rows="3" maxlength="2000" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white" placeholder="Tulis informasi untuk pelanggan...">{{ old('balasan_admin', $transaksi->balasan_admin) }}</textarea>
                        <button type="submit" class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-700 transition-colors shadow-sm">Kirim Balasan</button>
                    </form>
                @endif
            </section>

            @if($transaksi->feedback)
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Feedback Pelanggan</h3>
                <div class="mt-4 rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-900/50 dark:bg-blue-950/30">
                    <div class="flex items-center gap-2 text-amber-500">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="fas fa-star {{ $i <= (int) $transaksi->feedback->rating ? '' : 'opacity-30' }}"></i>
                        @endfor
                        <span class="ml-2 text-sm font-bold text-slate-700 dark:text-slate-200">{{ $transaksi->feedback->rating }}/5</span>
                    </div>
                    <p class="mt-3 text-sm text-slate-700 dark:text-slate-200 whitespace-pre-wrap">{{ $transaksi->feedback->message }}</p>
                </div>
            </section>
            @endif


        </div>

        <!-- KANAN: Timeline & Aksi -->
        <aside class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Timeline Pesanan</h3>
                
                @if($isCancelled)
                    <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-semibold text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                        <i class="fas fa-circle-xmark mr-2"></i>Pesanan dibatalkan
                        @if($transaksi->balasan_admin)<p class="mt-2 font-normal">{{ $transaksi->balasan_admin }}</p>@endif
                    </div>
                @else
                    <ol class="mt-6 relative">
                        @foreach($timeline as $key => $label)
                            @php 
                                $step = array_search($key, $timelineKeys, true); 
                                $completed = $currentStep !== false && $step <= $currentStep; 
                                $current = $status === $key; 
                            @endphp
                            <li class="relative flex gap-4 pb-8 last:pb-0">
                                @if(!$loop->last)
                                    <span class="absolute left-[15px] top-8 -bottom-1 w-0.5 {{ $completed && $step < $currentStep ? 'bg-blue-500' : 'bg-slate-200 dark:bg-slate-700' }}"></span>
                                @endif
                                
                                <span class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border-2 {{ $completed ? 'bg-blue-600 border-blue-600 text-white shadow-[0_0_0_4px_rgba(20,184,166,0.15)]' : 'bg-white border-slate-300 dark:bg-slate-900 dark:border-slate-600 text-transparent' }}">
                                    @if($completed) <i class="fas fa-check text-sm"></i> @endif
                                </span>
                                
                                <div class="pt-1.5">
                                    <span class="text-sm {{ $current ? 'font-bold text-blue-700 dark:text-blue-300' : ($completed ? 'font-medium text-slate-800 dark:text-slate-200' : 'text-slate-400 dark:text-slate-500') }}">
                                        {{ $label }}
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif

                <div class="mt-8 border-t border-slate-200 pt-5 dark:border-slate-800">
                    <h4 class="text-sm font-bold text-slate-900 dark:text-white">Aksi Berikutnya</h4>
                    @if($status === 'PENDING')
                        <div class="mt-4 grid gap-3">
                            @if(!$isManualVerifiable || strtoupper((string) $transaksi->payment_status) === 'PAID' || $transaksi->pembayaran_terverifikasi)
                                <form method="POST" action="{{ route('transaksis.enterpriseStatus', $transaksi->id) }}" data-loading-form>
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="DIKEMAS">
                                    <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white hover:bg-blue-700 dark:hover:bg-blue-500 transition-colors shadow-sm"><i class="fas fa-check mr-2"></i>Terima & Kemas Pesanan</button>
                                </form>
                            @else
                                <p class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900 dark:border-amber-700/70 dark:bg-amber-900/30 dark:text-amber-100">
                                    <i class="fas fa-triangle-exclamation mr-2 text-amber-600 dark:text-amber-300"></i>
                                    Pesanan belum dapat diterima sebelum {{ $verifyLabel }} diverifikasi.
                                </p>
                            @endif
                            <form method="POST" action="{{ route('transaksis.enterpriseStatus', $transaksi->id) }}" class="space-y-2" data-loading-form>
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="BATAL">
                                <label for="alasan_penolakan" class="block text-xs font-semibold text-slate-600 dark:text-slate-400">Alasan penolakan (wajib)</label>
                                <textarea id="alasan_penolakan" name="alasan_penolakan" required maxlength="500" rows="2" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-red-500 focus:ring-red-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white" placeholder="Jelaskan alasan pesanan ditolak"></textarea>
                                <button type="submit" class="w-full rounded-xl border border-red-300 bg-red-50 px-4 py-2.5 text-sm font-bold text-red-700 hover:bg-red-100 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300 dark:hover:bg-red-950 transition-colors"><i class="fas fa-xmark mr-2"></i>Tolak Pesanan</button>
                            </form>
                        </div>
                    @elseif($status === 'DIKEMAS')
                        <form method="POST" action="{{ route('transaksis.enterpriseStatus', $transaksi->id) }}" class="mt-4" data-loading-form>@csrf @method('PATCH')<input type="hidden" name="status" value="TRANSIT"><button class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white hover:bg-indigo-700 dark:bg-indigo-600 dark:text-white dark:hover:bg-indigo-400 transition-colors shadow-soft"><i class="fas fa-truck mr-2"></i>Kirim ke Kurir (Transit)</button></form>
                    @elseif($status === 'TRANSIT')
                        <form method="POST" action="{{ route('transaksis.enterpriseStatus', $transaksi->id) }}" class="mt-4" data-loading-form>@csrf @method('PATCH')<input type="hidden" name="status" value="TIBA"><button class="w-full rounded-xl bg-sky-700 px-4 py-3 text-sm font-bold text-white hover:bg-sky-800 dark:bg-sky-500 dark:text-sky-950 dark:hover:bg-sky-400 transition-colors shadow-soft"><i class="fas fa-location-dot mr-2"></i>Tandai Tiba</button></form>
                    @elseif($status === 'TIBA')
                        <form method="POST" action="{{ route('transaksis.enterpriseStatus', $transaksi->id) }}" class="mt-4" data-loading-form>@csrf @method('PATCH')<input type="hidden" name="status" value="SELESAI"><button class="w-full rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400 transition-colors shadow-soft"><i class="fas fa-check-double mr-2"></i>Selesaikan Pesanan</button></form>
                    @else
                        <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">Tidak ada aksi lanjutan untuk status {{ $status }}.</p>
                    @endif
                </div>
            </section>
        </aside>
    </div>

    <div class="mt-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Chat Pelanggan</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Terkait pesanan #{{ $transaksi->id }}</p>
                </div>
                <span id="chat-status-badge" class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ in_array($status, ['PENDING','DIKEMAS'], true) ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                    {{ in_array($status, ['PENDING','DIKEMAS'], true) ? 'Aktif' : 'Read-only' }}
                </span>
            </div>
            <div id="chat-messages" class="mt-4 h-80 overflow-y-auto space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-950/40">
                <p class="text-sm text-slate-500 dark:text-slate-400">Memuat pesan...</p>
            </div>
            @if(in_array($status, ['PENDING','DIKEMAS'], true))
            <form id="admin-chat-form" class="mt-4 flex gap-2">
                @csrf
                <input id="admin-chat-input" type="text" maxlength="2000" class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white" placeholder="Tulis balasan untuk pelanggan..." autocomplete="off">
                <button type="submit" class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-700 transition-colors"><i class="fas fa-paper-plane"></i></button>
            </form>
            @else
            <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">Chat hanya aktif saat pesanan PENDING/DIKEMAS.</p>
            @endif
        </section>
    </div>
</div>
<script>
    document.querySelectorAll('form[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('button[type="submit"], button:not([type])');
            if (!button) return;
            button.disabled = true;
            button.dataset.originalLabel = button.textContent.trim();
            button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Memproses...';
        });
    });
</script>
<script>
(function () {
    const messagesUrl = @json(route('transaksis.messages.index', $transaksi->id));
    const storeUrl = @json(route('transaksis.messages.store', $transaksi->id));
    const csrfToken = @json(csrf_token());
    const canChat = {{ in_array($status, ['PENDING', 'DIKEMAS'], true) ? 'true' : 'false' }};
    const container = document.getElementById('chat-messages');
    const form = document.getElementById('admin-chat-form');
    const input = document.getElementById('admin-chat-input');
    const badge = document.getElementById('chat-status-badge');
    if (!container) return;

    let lastSignature = '';

    function setChatState(active) {
        if (badge) {
            badge.textContent = active ? 'Aktif' : 'Read-only';
            badge.className = 'rounded-full px-2.5 py-1 text-[11px] font-semibold ' + (active ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300');
        }
        if (input) {
            input.disabled = !active;
            input.placeholder = active ? 'Tulis balasan untuk pelanggan...' : 'Chat tidak aktif untuk status ini';
            input.classList.toggle('opacity-60', !active);
            input.classList.toggle('cursor-not-allowed', !active);
        }
        if (form) {
            const btn = form.querySelector('button[type="submit"]');
            if (btn) { btn.disabled = !active; btn.classList.toggle('opacity-60', !active); btn.classList.toggle('cursor-not-allowed', !active); }
        }
    }

    function fmtTime(iso) {
        if (!iso) return '';
        const d = new Date(iso);
        if (isNaN(d.getTime())) return '';
        return d.toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
    }

    function renderMessages(messages) {
        const sig = JSON.stringify(messages.map(m => [m.id, m.is_admin, m.message, m.created_at]));
        if (sig === lastSignature) return;
        lastSignature = sig;
        container.innerHTML = '';
        if (!messages.length) {
            const empty = document.createElement('p');
            empty.className = 'text-sm text-slate-500 dark:text-slate-400 text-center py-6';
            empty.textContent = 'Belum ada pesan. Mulai percakapan dengan pelanggan.';
            container.appendChild(empty);
            return;
        }
        messages.forEach(msg => {
            const isAdmin = !!msg.is_admin;
            const row = document.createElement('div');
            row.className = 'flex ' + (isAdmin ? 'justify-end' : 'justify-start');
            const bubble = document.createElement('div');
            bubble.className = 'max-w-[80%] rounded-2xl px-4 py-2.5 text-sm shadow-sm ' + (isAdmin ? 'bg-blue-600 text-white rounded-br-md' : 'bg-white text-slate-800 border border-slate-200 dark:bg-slate-800 dark:text-slate-100 dark:border-slate-700 rounded-bl-md');
            const meta = document.createElement('div');
            meta.className = 'mb-1 text-[11px] font-semibold ' + (isAdmin ? 'text-blue-100 text-right' : 'text-slate-500 dark:text-slate-400');
            meta.textContent = (isAdmin ? 'Admin' : 'Pelanggan') + (msg.created_at ? ' \u2022 ' + fmtTime(msg.created_at) : '');
            const body = document.createElement('p');
            body.className = 'whitespace-pre-wrap break-words leading-relaxed';
            body.textContent = msg.message == null ? '' : String(msg.message);
            bubble.appendChild(meta); bubble.appendChild(body); row.appendChild(bubble); container.appendChild(row);
        });
        container.scrollTop = container.scrollHeight;
    }

    async function loadMessages() {
        try {
            const res = await fetch(messagesUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const json = await res.json();
            const data = Array.isArray(json.data) ? json.data : (Array.isArray(json) ? json : []);
            renderMessages(data);
        } catch (e) { }
    }

    setChatState(canChat);
    loadMessages();
    const pollId = setInterval(loadMessages, 3000);
    window.addEventListener('beforeunload', function () { clearInterval(pollId); });

    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!canChat || !input) return;
            const message = input.value.trim();
            if (!message) return;
            const btn = form.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;
            try {
                const res = await fetch(storeUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ message })
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || json.success === false) { alert(json.message || 'Gagal mengirim pesan.'); return; }
                input.value = '';
                await loadMessages();
            } catch (err) {
                alert('Gagal mengirim pesan. Periksa koneksi.');
            } finally {
                if (btn) btn.disabled = !canChat;
                if (input && canChat) input.focus();
            }
        });
    }
})();
</script>
@endsection
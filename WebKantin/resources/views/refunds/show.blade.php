@extends('layouts.admin')

@section('title', 'Detail Refund')
@section('page-title', 'Detail Pengajuan Refund')
@section('page-subtitle', 'Tinjau bukti dan proses permintaan refund')

@section('content')
<div class="space-y-6 animate-fade-in-up">
    <a href="{{ route('admin.refunds.index') }}" class="inline-flex items-center gap-2 text-sm text-blue-600 hover:text-blue-700 dark:text-blue-400"><i class="fas fa-arrow-left"></i> Kembali ke daftar</a>

    @if(session('success'))
        <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700 dark:border-blue-900/50 dark:bg-blue-950/30 dark:text-blue-300">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">{{ $errors->first() }}</div>
    @endif

    @php
        $hasProof = $refund->hasProofFile();
        $proofUrl = $hasProof ? $refund->proofUrl() : null;
        $status = strtolower($refund->status);
        $badge = match($status) { 'approved' => 'badge-selesai', 'rejected' => 'badge-batal', default => 'badge-pending' };
        $order = $refund->transaksi;
        $orderStatus = strtoupper((string) ($order->status ?? '-'));
        $paid = strtoupper((string) ($order->payment_status ?? '')) === 'PAID' || (bool) ($order->pembayaran_terverifikasi ?? false);
    @endphp

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="admin-panel rounded-2xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Refund #{{ $refund->id }}</h3>
                <span class="badge {{ $badge }}">{{ strtoupper($refund->status) }}</span>
            </div>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500 dark:text-slate-400">User</dt><dd class="font-semibold text-slate-800 dark:text-slate-200 text-right">{{ $refund->user->name ?? '-' }}<div class="text-xs font-normal text-slate-500">{{ $refund->user->email ?? '' }}</div></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500 dark:text-slate-400">Transaksi</dt><dd class="font-mono font-semibold text-blue-600 dark:text-blue-400">#{{ $refund->transaksi_id }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500 dark:text-slate-400">Status Pesanan</dt><dd class="font-semibold text-slate-800 dark:text-slate-200">{{ $orderStatus }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500 dark:text-slate-400">Payment</dt><dd class="font-semibold {{ $paid ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">{{ $paid ? 'PAID' : strtoupper($order->payment_status ?? 'UNPAID') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500 dark:text-slate-400">Total Order</dt><dd class="font-semibold text-slate-800 dark:text-slate-200">Rp {{ number_format((float)($order->total_harga ?? 0), 0, ',', '.') }}</dd></div>
                @if($refund->refund_amount !== null)
                <div class="flex justify-between gap-4"><dt class="text-slate-500 dark:text-slate-400">Nominal Refund</dt><dd class="font-semibold text-slate-800 dark:text-slate-200">Rp {{ number_format((float)$refund->refund_amount, 0, ',', '.') }}</dd></div>
                @endif
            </dl>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Alasan Pelanggan</p>
                <p class="text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line rounded-lg bg-slate-50 dark:bg-slate-800/60 p-3">{{ $refund->reason }}</p>
            </div>
            @if($refund->admin_note)
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Catatan Admin</p>
                <p class="text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line rounded-lg bg-slate-50 dark:bg-slate-800/60 p-3">{{ $refund->admin_note }}</p>
            </div>
            @endif
        </div>

        <div class="admin-panel rounded-2xl p-6 space-y-4">
            <h3 class="text-lg font-bold text-slate-900 dark:text-white">Bukti & Aksi</h3>
            @if($proofUrl)
                <button type="button"
                        data-proof-src="{{ $proofUrl }}"
                        data-proof-meta="#{{ $refund->id }} · {{ $refund->user->name ?? 'Siswa' }}"
                        class="group relative block overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-blue-500 dark:ring-slate-700">
                    <img src="{{ $proofUrl }}" alt="Bukti refund #{{ $refund->id }}"
                         class="max-h-[360px] w-auto max-w-full object-contain transition duration-200 group-hover:scale-[1.02]">
                    <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 rounded-lg bg-slate-900/70 px-2.5 py-1.5 text-[11px] font-semibold text-white backdrop-blur-sm opacity-0 transition group-hover:opacity-100">
                        <i class="fas fa-magnifying-glass-plus"></i> Perbesar
                    </span>
                </button>
                <p class="text-xs text-slate-500 dark:text-slate-400">Klik gambar untuk melihat ukuran penuh.</p>
            @elseif($refund->proof_image)
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">
                    <i class="fas fa-triangle-exclamation mr-1"></i>
                    Berkas bukti tercatat (<code class="font-mono">{{ $refund->proofPath() }}</code>) tetapi tidak ditemukan di <code class="font-mono">storage/app/public</code>.
                    Jalankan <code class="font-mono">php artisan storage:link</code> atau minta siswa mengunggah ulang.
                </div>
            @else
                <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                    <i class="fas fa-image mb-2 block text-2xl text-slate-300 dark:text-slate-600"></i>
                    Tidak ada gambar bukti.
                </div>
            @endif

            @if($refund->status === 'pending')
                @if($orderStatus !== 'SELESAI')
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">Anomali: status pesanan bukan SELESAI. Proses refund ditolak oleh sistem.</div>
                @endif
                <div class="grid gap-4 sm:grid-cols-2">
                    <form action="{{ route('admin.refunds.approve', $refund->id) }}" method="POST" class="space-y-2 rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                        @csrf
                        <label class="text-xs font-semibold text-slate-600 dark:text-slate-400">Nominal Refund</label>
                        <input type="number" name="refund_amount" min="0" step="1" value="{{ (int)($order->total_harga ?? 0) }}" class="input-anime text-sm" required>
                        <label class="text-xs font-semibold text-slate-600 dark:text-slate-400">Catatan Admin (opsional)</label>
                        <input type="text" name="admin_note" class="input-anime text-sm" placeholder="Catatan untuk pelanggan">
                        <button type="submit" class="btn-anime btn-emerald w-full"><i class="fas fa-check"></i> Approve</button>
                    </form>
                    <form action="{{ route('admin.refunds.reject', $refund->id) }}" method="POST" class="space-y-2 rounded-xl border border-slate-200 p-3 dark:border-slate-700" onsubmit="return confirm('Tolak pengajuan refund ini?')">
                        @csrf
                        <label class="text-xs font-semibold text-slate-600 dark:text-slate-400">Alasan Penolakan</label>
                        <textarea name="admin_note" class="input-anime text-sm min-h-[88px]" placeholder="Wajib isi alasan penolakan" required></textarea>
                        <button type="submit" class="btn-anime btn-rose w-full"><i class="fas fa-times"></i> Reject</button>
                    </form>
                </div>
            @else
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600 dark:border-slate-700 dark:bg-slate-800/40 dark:text-slate-300">Pengajuan ini sudah diproses ({{ strtoupper($refund->status) }}).</div>
            @endif
            @if($refund->status === 'rejected' && $refund->admin_note)
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 dark:border-rose-900/50 dark:bg-rose-950/30">
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-700 dark:text-rose-300">Alasan penolakan (dilihat siswa)</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-rose-800 dark:text-rose-200">{{ $refund->admin_note }}</p>
                </div>
            @endif

        </div>
    </div>
</div>

{{-- Lightbox bukti (Fase 7) --}}
<div id="proof-lightbox"
     class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/85 p-4 backdrop-blur-sm">
    <button type="button" id="proof-lightbox-close"
            class="absolute right-4 top-4 rounded-full bg-white/10 p-3 text-white transition hover:bg-white/20"
            aria-label="Tutup">
        <i class="fas fa-xmark text-lg"></i>
    </button>
    <div class="w-full max-w-3xl">
        <p id="proof-lightbox-meta" class="mb-2 text-center text-xs font-semibold uppercase tracking-wider text-slate-300"></p>
        <img id="proof-lightbox-img" src="" alt="Bukti refund ukuran penuh"
             class="mx-auto max-h-[75vh] w-auto rounded-xl ring-1 ring-white/20">
        <div class="mt-3 text-center">
            <a id="proof-lightbox-open" href="#" target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-4 py-2 text-xs font-semibold text-white transition hover:bg-white/20">
                <i class="fas fa-arrow-up-right-from-square"></i> Buka di tab baru
            </a>
        </div>
    </div>
</div>

<script>
(function () {
    var lightbox = document.getElementById('proof-lightbox');
    var img = document.getElementById('proof-lightbox-img');
    var meta = document.getElementById('proof-lightbox-meta');
    var open = document.getElementById('proof-lightbox-open');

    function close() {
        lightbox.classList.add('hidden');
        lightbox.classList.remove('flex');
        img.src = '';
    }

    document.querySelectorAll('[data-proof-src]').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            img.src = trigger.getAttribute('data-proof-src');
            open.href = trigger.getAttribute('data-proof-src');
            meta.textContent = 'Refund ' + (trigger.getAttribute('data-proof-meta') || '');
            lightbox.classList.remove('hidden');
            lightbox.classList.add('flex');
        });
    });

    document.getElementById('proof-lightbox-close').addEventListener('click', close);
    lightbox.addEventListener('click', function (event) {
        if (event.target === lightbox) { close(); }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { close(); }
    });
})();
</script>
@endsection

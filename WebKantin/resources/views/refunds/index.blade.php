@extends('layouts.admin')

@section('title', 'Refunds')
@section('page-title', 'Pengajuan Refund')
@section('page-subtitle', 'Kelola permintaan pengembalian dana pelanggan')

@section('content')
<div class="space-y-6 animate-fade-in-up">
    <div class="flex items-center justify-between">
        <p class="text-slate-600 dark:text-slate-400 text-sm">Total: <span class="text-rose-600 dark:text-rose-400 font-bold text-lg">{{ $refunds->total() }}</span> pengajuan</p>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700 dark:border-blue-900/50 dark:bg-blue-950/30 dark:text-blue-300">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">{{ $errors->first() }}</div>
    @endif

    <div class="admin-panel overflow-hidden rounded-2xl">
        @if($refunds->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900/40 dark:text-slate-300">
                        <th class="py-4 px-5 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">ID</th>
                        <th class="py-4 px-5 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">User</th>
                        <th class="py-4 px-5 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Transaksi</th>
                        <th class="py-4 px-5 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Alasan</th>
                        <th class="py-4 px-5 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Bukti</th>
                        <th class="py-4 px-5 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Status</th>
                        <th class="py-4 px-5 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                    @foreach($refunds as $refund)
                    @php
                        $hasProof = $refund->hasProofFile();
                        $proofUrl = $hasProof ? $refund->proofUrl() : null;
                        $status = strtolower($refund->status);
                        $badge = match($status) {
                            'approved' => 'badge-selesai',
                            'rejected' => 'badge-batal',
                            default => 'badge-pending',
                        };
                    @endphp
                    <tr class="bg-white text-slate-900 transition-colors hover:bg-slate-50 dark:bg-slate-900/30 dark:text-slate-100 dark:hover:bg-slate-800/40">
                        <td class="py-4 px-5 font-bold text-rose-600 dark:text-rose-400"><a href="{{ route('admin.refunds.show', $refund->id) }}" class="hover:underline">#{{ $refund->id }}</a></td>
                        <td class="py-4 px-5">
                            <p class="font-semibold">{{ $refund->user->name ?? '-' }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $refund->user->email ?? '' }}</p>
                        </td>
                        <td class="py-4 px-5">
                            <p class="font-mono text-xs font-bold text-blue-600 dark:text-blue-400">#{{ $refund->transaksi_id }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Rp {{ number_format((float)($refund->transaksi->total_harga ?? 0), 0, ',', '.') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ strtoupper($refund->transaksi->status ?? '-') }}</p>
                        </td>
                        <td class="py-4 px-5 max-w-xs">
                            <p class="text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line">{{ $refund->reason }}</p>
                            @if($refund->admin_note)
                                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400"><span class="font-semibold">Catatan admin:</span> {{ $refund->admin_note }}</p>
                            @endif
                        </td>
                        <td class="py-4 px-5">
                            @if($proofUrl)
                                <button type="button"
                                        data-proof-src="{{ $proofUrl }}"
                                        data-proof-meta="#{{ $refund->id }} · {{ $refund->user->name ?? 'Siswa' }}"
                                        class="group relative block overflow-hidden rounded-lg ring-1 ring-slate-200 transition hover:ring-2 hover:ring-blue-500 dark:ring-slate-700"
                                        title="Klik untuk memperbesar">
                                    <img src="{{ $proofUrl }}" alt="Bukti refund #{{ $refund->id }}"
                                         loading="lazy"
                                         class="h-16 w-16 object-cover transition duration-200 group-hover:scale-105">
                                    <span class="absolute inset-0 flex items-center justify-center bg-slate-900/60 opacity-0 transition group-hover:opacity-100">
                                        <i class="fas fa-magnifying-glass-plus text-sm text-white"></i>
                                    </span>
                                </button>
                            @else
                                <div class="flex h-16 w-16 flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-slate-300 text-center dark:border-slate-600">
                                    <i class="fas fa-image text-slate-300 dark:text-slate-600"></i>
                                    <span class="text-[9px] font-semibold uppercase leading-none text-slate-400 dark:text-slate-500">Tidak ada<br>gambar</span>
                                </div>
                            @endif
                        </td>
                        <td class="py-4 px-5">
                            <span class="badge {{ $badge }}">{{ strtoupper($refund->status) }}</span>
                            @if($refund->refund_amount !== null)
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Rp {{ number_format((float)$refund->refund_amount, 0, ',', '.') }}</p>
                            @endif
                        </td>
                        <td class="py-4 px-5">
                            @if($refund->status === 'pending')
                            <div class="flex flex-col gap-2 min-w-[220px]">
                                <form action="{{ route('admin.refunds.approve', $refund->id) }}" method="POST" class="space-y-2 rounded-lg border border-slate-200 p-2 dark:border-slate-700">
                                    @csrf
                                    <input type="number" name="refund_amount" min="0" step="1" value="{{ (int)($refund->transaksi->total_harga ?? 0) }}" class="input-anime text-xs !py-1.5" placeholder="Nominal refund" required>
                                    <input type="text" name="admin_note" class="input-anime text-xs !py-1.5" placeholder="Catatan admin (opsional)">
                                    <button type="submit" class="btn-anime btn-emerald w-full !py-1.5 !text-xs"><i class="fas fa-check"></i> Approve</button>
                                </form>
                                <form action="{{ route('admin.refunds.reject', $refund->id) }}" method="POST"
                                      data-reject-form
                                      data-reject-target="{{ route('admin.refunds.reject', $refund->id) }}"
                                      data-reject-label="#{{ $refund->id }} · {{ $refund->user->name ?? 'Siswa' }}"
                                      class="mt-2">
                                    @csrf
                                    <button type="button" data-reject-open
                                            class="btn-anime btn-rose w-full !py-1.5 !text-xs">
                                        <i class="fas fa-times"></i> Tolak
                                    </button>
                                </form>
                            </div>
                            @else
                                <span class="text-xs text-slate-500 dark:text-slate-400">Sudah diproses</span>
                            @endif

                            {{-- Fase 12 — hapus refund + bukti fisiknya (khusus yang ditolak) --}}
                            @if (strtolower((string) $refund->status) !== 'approved')
                                <form method="POST" action="{{ route('admin.refunds.destroy', $refund->id) }}"
                                      onsubmit="return confirm('Hapus refund #{{ $refund->id }} beserta bukti gambarnya?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="mt-2 inline-flex items-center gap-1 rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 dark:border-rose-900/70 dark:text-rose-300 dark:hover:bg-rose-900/30"
                                            title="Hapus data & bukti gambar">
                                        <i class="fas fa-trash-can"></i> Hapus
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200 dark:border-slate-700/50 bg-slate-50 dark:bg-slate-900/50">{{ $refunds->links() }}</div>
        @else
        <div class="text-center py-20">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-slate-100 dark:bg-slate-800/50 mb-4"><i class="fas fa-rotate-left text-slate-400 text-3xl"></i></div>
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">Belum ada pengajuan refund</h3>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Pengajuan dari pelanggan akan muncul di sini.</p>
        </div>
        @endif
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════════
     Lightbox bukti refund + modal alasan penolakan (Fase 7)
     Tanpa library tambahan agar tidak menambah beban halaman.
══════════════════════════════════════════════════════════════════ --}}
<div id="proof-lightbox"
     class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/85 p-4 backdrop-blur-sm">
    <button type="button" id="proof-lightbox-close"
            class="absolute right-4 top-4 rounded-full bg-white/10 p-3 text-white transition hover:bg-white/20"
            aria-label="Tutup">
        <i class="fas fa-xmark text-lg"></i>
    </button>
    <div class="max-w-3xl w-full">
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

<div id="reject-modal"
     class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-slate-900">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600 dark:bg-rose-900/40 dark:text-rose-400">
                <i class="fas fa-circle-exclamation"></i>
            </div>
            <div class="min-w-0">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Tolak Pengajuan Refund</h3>
                <p id="reject-modal-target" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"></p>
            </div>
        </div>

        <form id="reject-modal-form" method="POST" class="mt-4 space-y-3">
            @csrf
            <label for="reject-reason" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                Alasan penolakan <span class="text-rose-500">*</span>
            </label>
            <textarea id="reject-reason" name="admin_note" rows="4" required minlength="5" maxlength="1000"
                      class="input-anime text-sm"
                      placeholder="Contoh: Bukti foto tidak sesuai dengan pesanan yang diklaim."></textarea>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Alasan ini disimpan ke database dan dapat dilihat siswa pada detail refund/pesanan.
            </p>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" id="reject-modal-cancel"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800">
                    Batal
                </button>
                <button type="submit" class="btn-anime btn-rose !py-2 !text-sm">
                    <i class="fas fa-paper-plane"></i> Kirim Penolakan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    // ── Lightbox bukti ────────────────────────────────────────────────
    var lightbox = document.getElementById('proof-lightbox');
    var lightboxImg = document.getElementById('proof-lightbox-img');
    var lightboxMeta = document.getElementById('proof-lightbox-meta');
    var lightboxOpen = document.getElementById('proof-lightbox-open');

    function closeLightbox() {
        lightbox.classList.add('hidden');
        lightbox.classList.remove('flex');
        lightboxImg.src = '';
    }

    document.querySelectorAll('[data-proof-src]').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            lightboxImg.src = trigger.getAttribute('data-proof-src');
            lightboxOpen.href = trigger.getAttribute('data-proof-src');
            lightboxMeta.textContent = 'Refund ' + (trigger.getAttribute('data-proof-meta') || '');
            lightbox.classList.remove('hidden');
            lightbox.classList.add('flex');
        });
    });

    document.getElementById('proof-lightbox-close').addEventListener('click', closeLightbox);
    lightbox.addEventListener('click', function (event) {
        if (event.target === lightbox) { closeLightbox(); }
    });

    // ── Modal alasan penolakan ────────────────────────────────────────
    var modal = document.getElementById('reject-modal');
    var modalForm = document.getElementById('reject-modal-form');
    var modalTarget = document.getElementById('reject-modal-target');
    var reason = document.getElementById('reject-reason');

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        reason.value = '';
    }

    document.querySelectorAll('[data-reject-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            var form = button.closest('[data-reject-form]');
            modalForm.action = form.getAttribute('data-reject-target');
            modalTarget.textContent = form.getAttribute('data-reject-label') || '';
            modalForm.querySelector('[name="admin_note"]').value = '';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(function () { reason.focus(); }, 50);
        });
    });

    document.getElementById('reject-modal-cancel').addEventListener('click', closeModal);
    modal.addEventListener('click', function (event) {
        if (event.target === modal) { closeModal(); }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') { return; }
        if (!modal.classList.contains('hidden')) { closeModal(); }
        if (!lightbox.classList.contains('hidden')) { closeLightbox(); }
    });
})();
</script>
@endsection

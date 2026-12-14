@extends('layouts.admin')

@section('title', 'Pesanan Kantin')
@section('page-title', 'Papan Pesanan Kantin')
@section('page-subtitle', $kantin->nama . ' • SLA konfirmasi ' . $slaMinutes . ' menit')

@section('content')
<div class="space-y-6 animate-fade-in-up">

    {{-- Flash message --}}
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

    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-slate-500 dark:text-slate-400">
            <i class="fas fa-rotate mr-1"></i>
            <span id="live-dot" class="inline-block h-2 w-2 rounded-full bg-emerald-500 align-middle"></span>
            Auto-refresh tiap 5 detik · <span id="live-status">memantau pesanan baru…</span>
        </p>
        <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
            <input type="checkbox" id="live-toggle" checked class="h-4 w-4 rounded border-slate-300 text-blue-600">
            Aktifkan
        </label>
    </div>

    <div class="admin-panel overflow-hidden rounded-2xl shadow-sm" id="kantin-board"
         data-server-now="{{ now()->getTimestamp() * 1000 }}"
         data-feed-url="{{ route('kantin.orders.feed') }}"
         data-signature="{{ $orders->count() }}:{{ (int) ($orders->max('id') ?? 0) }}">
        @if ($orders->isEmpty())
            <div class="p-10 text-center text-slate-500 dark:text-slate-400">
                <i class="fas fa-mug-hot mb-3 block text-3xl opacity-50"></i>
                Belum ada pesanan aktif untuk kantin ini.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900/40 dark:text-slate-300">
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Pesanan</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Item</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Total</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @foreach ($orders as $order)
                            @php
                                $status = strtoupper((string) $order->status);
                                $badge = match ($status) {
                                    'PENDING'  => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                                    'DIKEMAS'  => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
                                    'TRANSIT'  => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300',
                                    'TIBA'     => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                                    default    => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                                };
                            @endphp
                            <tr class="bg-white text-slate-900 hover:bg-slate-50 dark:bg-slate-900/30 dark:text-white dark:hover:bg-slate-800/40">
                                <td class="px-5 py-4">
                                    <div class="font-bold text-blue-600 dark:text-blue-400">#{{ $order->id }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $order->nama_pemesan }}</div>
                                </td>
                                <td class="max-w-xs px-5 py-4 text-sm">
                                    {{ $order->menu_pesanan }}
                                    <div class="text-xs text-slate-500 dark:text-slate-400">x{{ (int) $order->jumlah }}</div>
                                </td>
                                <td class="px-5 py-4 text-sm font-semibold">
                                    Rp{{ number_format((float) $order->total_harga, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $badge }}">{{ $status }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($status === 'PENDING')
                                        {{-- Countdown SLA: dihitung dari jam server --}}
                                        <div class="mb-2 flex items-center gap-2">
                                            <i class="fas fa-hourglass-half text-xs text-slate-400"></i>
                                            <span data-countdown="{{ $order->sla_deadline_ms }}"
                                                  class="font-mono text-sm font-bold text-amber-600 dark:text-amber-400">--:--</span>
                                            <span class="text-[11px] text-slate-400">(sisa waktu)</span>
                                        </div>

                                        <form method="POST" action="{{ route('kantin.orders.accept', $order->id) }}" data-accept>
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow transition hover:bg-blue-700">
                                                <i class="fas fa-check"></i> Terima Pesanan
                                            </button>
                                        </form>

                                        <span data-expired
                                              class="hidden items-center gap-2 rounded-lg bg-rose-100 px-3 py-2 text-xs font-bold text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">
                                            <i class="fas fa-clock"></i> Kedaluwarsa (Auto-Cancel)
                                        </span>
                                    @elseif (in_array($status, ['DIKEMAS', 'TRANSIT'], true))
                                        <form method="POST" action="{{ route('kantin.orders.ready', $order->id) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow transition hover:bg-emerald-700">
                                                <i class="fas fa-bell-concierge"></i> Siap Diambil
                                            </button>
                                        </form>
                                    @elseif ($status === 'TIBA')
                                        <form method="POST" action="{{ route('kantin.orders.complete', $order->id) }}"
                                              class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            <input type="text" name="pickup_code" maxlength="10" required
                                                   value="{{ old('pickup_code') }}"
                                                   data-pickup-input
                                                   placeholder="A-042"
                                                   class="w-28 rounded-lg border border-slate-300 px-3 py-2 text-center font-mono text-sm uppercase tracking-wider focus:border-blue-500 focus:outline-none dark:border-slate-600 dark:bg-slate-800 dark:text-white">
                                            <button type="submit"
                                                    class="inline-flex items-center gap-2 rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white shadow transition hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600">
                                                <i class="fas fa-hand-holding-heart"></i> Selesaikan Pesanan
                                            </button>
                                        </form>
                                        @if ($order->pickup_code)
                                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                                Kode pesanan ini: <span class="font-mono font-bold">{{ $order->pickup_code }}</span>
                                            </p>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<script>
(function () {
    var nodes = document.querySelectorAll('[data-countdown]');
    if (!nodes.length) { return; }

    // Selisih jam perangkat kasir vs jam server. Tanpa koreksi ini, countdown
    // bisa meleset (atau langsung 00:00) hanya karena jam PC salah.
    var board = document.getElementById('kantin-board');
    var serverNow = Number(board && board.getAttribute('data-server-now')) || 0;
    var skew = serverNow ? (Date.now() - serverNow) : 0;

    function format(ms) {
        var total = Math.max(0, Math.floor(ms / 1000));
        var minutes = Math.floor(total / 60);
        var seconds = total % 60;
        return (minutes < 10 ? '0' : '') + minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
    }

    function tick() {
        var now = Date.now() - skew;

        nodes.forEach(function (el) {
            var deadline = Number(el.getAttribute('data-countdown') || 0);
            var remaining = deadline - now;
            var row = el.closest('tr');
            var acceptForm = row ? row.querySelector('[data-accept]') : null;
            var expiredBadge = row ? row.querySelector('[data-expired]') : null;

            if (!deadline) {
                el.textContent = '--:--';
                return;
            }

            if (remaining > 0) {
                el.textContent = format(remaining);
                el.classList.remove('text-rose-600', 'dark:text-rose-400');
                if (acceptForm) { acceptForm.classList.remove('hidden'); }
                if (expiredBadge) { expiredBadge.classList.add('hidden'); expiredBadge.classList.remove('inline-flex'); }
            } else {
                el.textContent = '00:00';
                el.classList.add('text-rose-600', 'dark:text-rose-400');
                if (acceptForm) { acceptForm.classList.add('hidden'); }
                if (expiredBadge) { expiredBadge.classList.remove('hidden'); expiredBadge.classList.add('inline-flex'); }
            }
        });
    }

    tick();
    setInterval(tick, 1000);
})();

// ── Fase 6.3: auto-refresh papan pesanan ────────────────────────────────
(function () {
    var board = document.getElementById('kantin-board');
    var toggle = document.getElementById('live-toggle');
    var status = document.getElementById('live-status');
    var dot = document.getElementById('live-dot');

    if (!board || !toggle) { return; }

    var feedUrl = board.getAttribute('data-feed-url');
    var signature = board.getAttribute('data-signature') || '';
    var POLL_MS = 5000;

    function setStatus(text, ok) {
        if (status) { status.textContent = text; }
        if (dot) {
            dot.classList.toggle('bg-emerald-500', ok);
            dot.classList.toggle('bg-slate-400', !ok);
        }
    }

    async function poll() {
        if (!toggle.checked) { return; }

        // Jangan reload saat kasir sedang mengetik kode pickup.
        var active = document.activeElement;
        if (active && active.hasAttribute && active.hasAttribute('data-pickup-input')) { return; }

        try {
            var response = await fetch(feedUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });

            if (!response.ok) { setStatus('gagal memantau (HTTP ' + response.status + ')', false); return; }

            var data = await response.json();
            var latest = String(data.count) + ':' + String(data.latest_id);

            if (latest !== signature) {
                setStatus('pesanan baru masuk — memuat ulang…', true);
                window.location.reload();
                return;
            }

            setStatus('terakhir dicek ' + new Date().toLocaleTimeString('id-ID'), true);
        } catch (e) {
            setStatus('koneksi terputus', false);
        }
    }

    toggle.addEventListener('change', function () {
        if (toggle.checked) {
            poll();
        } else {
            setStatus('auto-refresh dimatikan', false);
        }
    });

    setInterval(poll, POLL_MS);
})();
</script>
@endsection

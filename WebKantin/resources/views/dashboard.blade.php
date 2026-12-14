@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Ringkasan performa dan aktivitas E-Kantin')

@section('content')
<div class="space-y-6 animate-fade-in-up">
    <div class="admin-panel rounded-2xl p-6 transition-colors duration-300">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    <i class="fas fa-chart-line mr-2 text-blue-600 dark:text-blue-400"></i>
                    Analitik Dashboard
                </h1>
                <p class="mt-1 text-slate-600 dark:text-slate-400">
                    Selamat datang kembali, {{ Auth::user()->name }}. Berikut ringkasan performa E-Kantin.
                </p>
            </div>
            <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-800 dark:border-blue-800/70 dark:bg-blue-900/30 dark:text-blue-300">
                <span class="h-2 w-2 rounded-full bg-blue-500"></span>
                Data terkini
            </span>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <article class="admin-panel group relative overflow-hidden rounded-2xl p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-md">
            <div class="relative flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Pendapatan</p>
                    <p id="dashboard-total-revenue" class="mt-3 text-2xl font-extrabold text-slate-900 dark:text-white">Rp {{ number_format($totalRevenue ?? 0, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Dari pesanan berstatus selesai</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                    <i class="fas fa-money-bill-wave"></i>
                </span>
            </div>
        </article>

        <article class="admin-panel group relative overflow-hidden rounded-2xl p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-md">
            <div class="relative flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Pesanan</p>
                    <p id="dashboard-total-orders" class="mt-3 text-2xl font-extrabold text-slate-900 dark:text-white">{{ number_format($totalOrders ?? 0, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                        <span id="dashboard-pending-orders" class="font-semibold text-amber-700 dark:text-amber-300">{{ number_format($pendingOrders ?? 0, 0, ',', '.') }}</span>
                        masih menunggu
                    </p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                    <i class="fas fa-receipt"></i>
                </span>
            </div>
        </article>

        <article class="admin-panel group relative overflow-hidden rounded-2xl p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-md sm:col-span-2 xl:col-span-1">
            <div class="relative flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Menu</p>
                    <p class="mt-3 text-2xl font-extrabold text-slate-900 dark:text-white">{{ number_format($totalMenus ?? 0, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Menu terdaftar di seluruh kantin</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                    <i class="fas fa-utensils"></i>
                </span>
            </div>
        </article>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="admin-panel min-w-0 rounded-2xl p-5 transition-colors duration-300 sm:p-6 xl:col-span-2">
            <div class="mb-5">
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">
                    <i class="fas fa-chart-line mr-2 text-blue-600 dark:text-blue-400"></i>
                    Pendapatan 7 Hari Terakhir
                </h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Akumulasi harian dari pesanan yang telah selesai</p>
            </div>
            <div class="relative h-72 w-full">
                <canvas id="revenueChart" role="img" aria-label="Grafik pendapatan harian tujuh hari terakhir"></canvas>
            </div>
            <p id="revenue-chart-error" class="mt-3 hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-300" role="status">
                Grafik tidak dapat dimuat. Periksa koneksi ke Chart.js lalu muat ulang halaman.
            </p>
        </section>

        <section class="admin-panel rounded-2xl p-5 transition-colors duration-300 sm:p-6">
            <div class="mb-5">
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">
                    <i class="fas fa-trophy mr-2 text-amber-500"></i>
                    Top 5 Menu Terlaris
                </h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Berdasarkan jumlah porsi yang dipesan</p>
            </div>

            @if($topMenus->isEmpty())
                <div class="flex min-h-48 flex-col items-center justify-center text-center text-slate-500 dark:text-slate-400">
                    <i class="fas fa-chart-bar mb-3 text-3xl text-slate-400 dark:text-slate-600"></i>
                    <p class="text-sm">Belum ada data detail pesanan.</p>
                </div>
            @else
                <ol class="space-y-3">
                    @foreach($topMenus as $index => $menu)
                        <li class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700 dark:bg-slate-800/40">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-sm font-bold text-blue-800 dark:bg-blue-900/50 dark:text-blue-300">{{ $index + 1 }}</span>
                            <span class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $menu['nama_menu'] }}</span>
                            <span class="shrink-0 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-800 dark:border-blue-800 dark:bg-blue-900/40 dark:text-blue-300">
                                {{ number_format($menu['jumlah_terjual'], 0, ',', '.') }} porsi
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>

    <section class="admin-panel overflow-hidden rounded-2xl transition-colors duration-300">
        <div class="flex flex-wrap items-center justify-between gap-3 p-5 sm:p-6">
            <div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">
                    <i class="fas fa-clock mr-2 text-amber-500 dark:text-amber-400"></i>
                    Pesanan Terbaru
                </h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Aktivitas pesanan yang baru masuk</p>
            </div>
            <a href="{{ route('transaksis.index') }}" class="text-sm font-semibold text-blue-700 transition hover:text-blue-600 dark:text-blue-300 dark:hover:text-blue-200">
                Lihat semua <i class="fas fa-arrow-right ml-1 text-xs"></i>
            </a>
        </div>

        @if($recentTransactions->isEmpty())
            <div class="px-5 pb-8 text-center text-slate-500 dark:text-slate-400">
                <i class="fas fa-inbox mb-2 text-3xl"></i>
                <p class="text-sm">Belum ada pesanan masuk.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] border-collapse">
                    <thead>
                        <tr class="border-y border-slate-200 bg-slate-50/90 dark:border-slate-700 dark:bg-slate-900/70">
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">ID</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pemesan</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @foreach($recentTransactions as $transaksi)
                            @php
                                $statusClasses = match($transaksi->status) {
                                    'PENDING' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800/70 dark:bg-amber-900/30 dark:text-amber-300',
                                    'DIKEMAS', 'PROSES' => 'border-blue-200 bg-blue-50 text-blue-800 dark:border-blue-800/70 dark:bg-blue-900/30 dark:text-blue-300',
                                    'READY', 'SIAP' => 'border-indigo-200 bg-indigo-50 text-indigo-800 dark:border-indigo-800/70 dark:bg-indigo-900/30 dark:text-indigo-300',
                                    'TRANSIT' => 'border-indigo-200 bg-indigo-50 text-indigo-800 dark:border-indigo-800/70 dark:bg-indigo-900/30 dark:text-indigo-300',
                                    'TIBA' => 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-800/70 dark:bg-sky-900/30 dark:text-sky-300',
                                    'COMPLETED', 'SELESAI' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800/70 dark:bg-emerald-900/30 dark:text-emerald-300',
                                    'CANCELLED', 'BATAL' => 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800/70 dark:bg-rose-900/30 dark:text-rose-300',
                                    default => 'border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
                                };
                            @endphp
                            <tr class="bg-white text-slate-900 transition-colors hover:bg-slate-50 dark:bg-transparent dark:text-white dark:hover:bg-slate-800/50">
                                <td class="whitespace-nowrap px-5 py-4 font-mono text-xs font-bold">#{{ $transaksi->id }}</td>
                                <td class="px-5 py-4 font-medium">{{ $transaksi->nama_pemesan ?? $transaksi->nama_siswa }}</td>
                                <td class="whitespace-nowrap px-5 py-4 font-semibold">Rp {{ number_format($transaksi->total_harga, 0, ',', '.') }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-bold {{ $statusClasses }}">{{ $transaksi->status }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-500 dark:text-slate-400">
                                    {{ ($transaksi->tanggal ?? $transaksi->created_at)?->diffForHumans() ?? '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('revenueChart');
    if (!canvas) return;
    const chartError = document.getElementById('revenue-chart-error');
    if (typeof Chart === 'undefined') {
        chartError?.classList.remove('hidden');
        return;
    }

    let isDark = document.body.classList.contains('dark');
    const context = canvas.getContext('2d');
    if (!context) {
        chartError?.classList.remove('hidden');
        return;
    }
    const gradient = context.createLinearGradient(0, 0, 0, canvas.clientHeight || 300);
    gradient.addColorStop(0, 'rgba(34, 197, 94, 0.28)');
    gradient.addColorStop(1, 'rgba(14, 165, 233, 0.02)');

    const chart = new Chart(canvas, {
        type: 'line',
        data: {
            labels: @json($chartLabels),
            datasets: [{
                label: 'Pendapatan',
                data: @json($chartRevenue),
                borderColor: '#16a34a',
                backgroundColor: gradient,
                pointBackgroundColor: '#0284c7',
                pointBorderColor: isDark ? '#0f172a' : '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                borderWidth: 3,
                fill: true,
                tension: 0.35
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: isDark ? '#0f172a' : '#ffffff',
                    titleColor: isDark ? '#f1f5f9' : '#0f172a',
                    bodyColor: isDark ? '#cbd5e1' : '#334155',
                    borderColor: isDark ? '#334155' : '#e2e8f0',
                    borderWidth: 1,
                    callbacks: {
                        label: (context) => `Pendapatan: Rp ${Number(context.raw).toLocaleString('id-ID')}`
                    }
                }
            },
            scales: {
                x: {
                    ticks: { color: isDark ? '#cbd5e1' : '#475569' },
                    grid: { display: false }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: isDark ? '#cbd5e1' : '#475569',
                        callback: (value) => `Rp ${Number(value).toLocaleString('id-ID')}`
                    },
                    grid: { color: isDark ? 'rgba(71, 85, 105, 0.35)' : 'rgba(203, 213, 225, 0.55)' }
                }
            }
        }
    });

    const updateChartTheme = () => {
        isDark = document.body.classList.contains('dark');
        const colors = {
            foreground: isDark ? '#cbd5e1' : '#475569',
            tooltipBackground: isDark ? '#0f172a' : '#ffffff',
            tooltipTitle: isDark ? '#f1f5f9' : '#0f172a',
            tooltipBody: isDark ? '#cbd5e1' : '#334155',
            border: isDark ? '#334155' : '#e2e8f0',
            grid: isDark ? 'rgba(71, 85, 105, 0.35)' : 'rgba(203, 213, 225, 0.55)'
        };

        chart.data.datasets[0].pointBorderColor = isDark ? '#0f172a' : '#ffffff';
        chart.options.plugins.tooltip.backgroundColor = colors.tooltipBackground;
        chart.options.plugins.tooltip.titleColor = colors.tooltipTitle;
        chart.options.plugins.tooltip.bodyColor = colors.tooltipBody;
        chart.options.plugins.tooltip.borderColor = colors.border;
        chart.options.scales.x.ticks.color = colors.foreground;
        chart.options.scales.y.ticks.color = colors.foreground;
        chart.options.scales.y.grid.color = colors.grid;
        chart.update();
    };

    document.getElementById('theme-toggle')?.addEventListener('change', updateChartTheme);
    new MutationObserver(updateChartTheme).observe(document.body, {
        attributes: true,
        attributeFilter: ['class']
    });

    let analyticsRequestInProgress = false;
    const refreshAnalytics = async () => {
        if (analyticsRequestInProgress || document.visibilityState === 'hidden') return;
        analyticsRequestInProgress = true;
        try {
            const response = await fetch(@json(route('dashboard.analytics')), {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                credentials: 'same-origin'
            });
            if (!response.ok) throw new Error(`Dashboard analytics request failed (${response.status}).`);
            const data = await response.json();
            if (!Array.isArray(data.chart_labels) || !Array.isArray(data.chart_revenue)) {
                throw new Error('Dashboard analytics response is invalid.');
            }
            chart.data.labels = data.chart_labels;
            chart.data.datasets[0].data = data.chart_revenue;
            chart.update('none');
            const revenue = document.getElementById('dashboard-total-revenue');
            const orders = document.getElementById('dashboard-total-orders');
            const pending = document.getElementById('dashboard-pending-orders');
            if (revenue) revenue.textContent = `Rp ${Number(data.total_revenue).toLocaleString('id-ID')}`;
            if (orders) orders.textContent = Number(data.total_orders).toLocaleString('id-ID');
            if (pending) pending.textContent = Number(data.pending_orders).toLocaleString('id-ID');
        } catch (error) {
            console.error('Gagal memperbarui analitik dashboard.', error);
        } finally {
            analyticsRequestInProgress = false;
        }
    };
    window.setInterval(refreshAnalytics, 10000);
});
</script>
@endsection

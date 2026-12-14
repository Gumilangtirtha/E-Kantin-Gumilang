@extends('layouts.admin')

@section('title', 'Ulasan Pengguna')
@section('page-title', 'Manajemen Ulasan')
@section('page-subtitle', 'Pantau masukan dan pengalaman pengguna kantin')

@section('content')
<div class="space-y-6" id="feedback-live" data-feedback-count="{{ $totalFeedbacks }}" data-feedback-latest-id="{{ $latestFeedbackId }}">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400">
                Seluruh ulasan pelanggan yang masuk dari aplikasi E-Kantin.
            </p>
        </div>
        <div class="inline-flex w-fit items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
            <span class="h-2 w-2 rounded-full bg-blue-500"></span>
            Data ulasan terbaru
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="flex items-center gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-medium text-blue-800 dark:border-blue-800 dark:bg-blue-950/40 dark:text-blue-300">
            <i class="fas fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <section aria-label="Ringkasan ulasan" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-colors dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">Total Ulasan</p>
                    <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">{{ number_format($totalFeedbacks) }}</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Semua ulasan yang tercatat</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                    <i class="fas fa-comments"></i>
                </span>
            </div>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-colors dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">Rata-rata Rating (Bintang)</p>
                    <div class="mt-3 flex items-center gap-2">
                        <p class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">{{ number_format((float) $averageRating, 1) }}</p>
                        <i class="fas fa-star text-lg text-amber-500 dark:text-amber-400" aria-hidden="true"></i>
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Dari skala 1 sampai 5</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                    <i class="fas fa-chart-line"></i>
                </span>
            </div>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-colors dark:border-slate-800 dark:bg-slate-900 sm:col-span-2 xl:col-span-1">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">Jumlah Ulasan Bintang 5</p>
                    <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">{{ number_format($fiveStarFeedbacks) }}</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Ulasan dengan rating tertinggi</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400">
                    <i class="fas fa-award"></i>
                </span>
            </div>
        </article>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-1 border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Daftar Ulasan</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">Ulasan terbaru ditampilkan lebih dahulu. Hapus ulasan yang melanggar kebijakan, termasuk komentar kasar.</p>
        </div>

        @if ($feedbacks->count())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1050px] border-collapse text-left">
                    <thead>
                        <tr class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                            <th scope="col" class="px-5 py-4">No</th>
                            <th scope="col" class="px-5 py-4">Tanggal</th>
                            <th scope="col" class="px-5 py-4">Nama Pengulas</th>
                            <th scope="col" class="px-5 py-4">Nama Kantin</th>
                            <th scope="col" class="px-5 py-4">Rating</th>
                            <th scope="col" class="px-5 py-4">Komentar</th>
                            <th scope="col" class="px-5 py-4">Gambar</th>
                            <th scope="col" class="px-5 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @foreach ($feedbacks as $feedback)
                            <tr class="bg-white transition-colors hover:bg-slate-50/80 dark:bg-slate-900 dark:hover:bg-slate-800/50">
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-500 dark:text-slate-400">
                                    {{ $feedbacks->firstItem() + $loop->index }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600 dark:text-slate-300">
                                    @if ($feedback->created_at)
                                        <time datetime="{{ $feedback->created_at->toIso8601String() }}">
                                            {{ $feedback->created_at->format('d M Y, H:i') }}
                                        </time>
                                    @else
                                        <span class="text-slate-400 dark:text-slate-500">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-semibold text-slate-800 dark:text-slate-100">
                                        {{ $feedback->user_name ?: ($feedback->transaksi->nama_pemesan ?? $feedback->transaksi->nama_siswa ?? 'Pengguna') }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($feedback->kantin)
                                        <span class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-200">
                                            <i class="fas fa-store text-xs text-blue-500 dark:text-blue-400" aria-hidden="true"></i>
                                            {{ $feedback->kantin->nama }}
                                        </span>
                                    @else
                                        <span class="text-sm italic text-slate-400 dark:text-slate-500">Kantin tidak tersedia</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center gap-0.5" role="img" aria-label="Rating {{ $feedback->rating }} dari 5 bintang">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <i class="{{ $star <= $feedback->rating ? 'fas' : 'far' }} fa-star text-sm {{ $star <= $feedback->rating ? 'text-amber-500 dark:text-amber-400' : 'text-slate-300 dark:text-slate-600' }}" aria-hidden="true"></i>
                                        @endfor
                                        <span class="ml-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300">{{ $feedback->rating }}/5</span>
                                    </div>
                                </td>
                                <td class="max-w-sm px-5 py-4">
                                    <p class="whitespace-pre-line break-words text-sm leading-6 text-slate-600 dark:text-slate-300">
                                        {{ $feedback->message ?: 'Tidak ada komentar.' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($feedback->hasFeedbackImage())
                                        {{-- Fase 11 — thumbnail, klik untuk lightbox --}}
                                        <button type="button"
                                                class="js-feedback-photo group relative block h-16 w-16 overflow-hidden rounded-lg ring-1 ring-slate-200 transition hover:ring-2 hover:ring-blue-500 dark:ring-slate-600"
                                                data-photo="{{ $feedback->feedbackImageUrl() }}"
                                                data-meta="{{ $feedback->user_name }} • {{ $feedback->created_at?->format('d M Y H:i') }}"
                                                aria-label="Lihat foto ulasan dari {{ $feedback->user_name }}">
                                            <img src="{{ $feedback->feedbackImageUrl() }}"
                                                 alt="Foto ulasan {{ $feedback->user_name }}"
                                                 loading="lazy"
                                                 class="h-16 w-16 object-cover transition duration-200 group-hover:scale-105">
                                            <span class="absolute inset-0 hidden items-center justify-center bg-slate-900/40 text-white group-hover:flex">
                                                <i class="fas fa-magnifying-glass-plus text-sm" aria-hidden="true"></i>
                                            </span>
                                        </button>
                                    @else
                                        <span class="text-xs italic text-slate-400 dark:text-slate-500">Tidak ada gambar</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <form action="{{ route('feedbacks.destroy', $feedback->id) }}" method="POST" onsubmit="return confirm('Hapus ulasan ini? Tindakan ini tidak dapat dibatalkan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:border-rose-300 hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2 dark:border-rose-900/70 dark:bg-rose-950/40 dark:text-rose-300 dark:hover:bg-rose-900/50 dark:focus:ring-offset-slate-900" aria-label="Hapus ulasan dari {{ $feedback->user_name }}">
                                            <i class="fas fa-trash-can" aria-hidden="true"></i>
                                            Hapus Ulasan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-950/40 sm:px-6">
                {{ $feedbacks->links() }}
            </div>
        @else
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                    <i class="fas fa-comment-slash text-xl" aria-hidden="true"></i>
                </span>
                <h3 class="mt-4 text-base font-bold text-slate-800 dark:text-white">Belum ada ulasan</h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Ulasan yang dikirim dari aplikasi akan muncul di halaman ini.</p>
            </div>
        @endif
    </section>
</div>
<script>
    (() => {
        const container = document.getElementById('feedback-live');
        if (!container) return;
        const currentCount = Number(container.dataset.feedbackCount);
        const currentLatestId = Number(container.dataset.feedbackLatestId);
        let checking = false;

        const checkFeedback = async () => {
            if (checking || document.visibilityState === 'hidden') return;
            checking = true;
            try {
                const response = await fetch(@json(route('feedbacks.latestCount')), {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                    credentials: 'same-origin'
                });
                if (!response.ok) throw new Error(`Pemeriksaan ulasan gagal (HTTP ${response.status}).`);
                const data = await response.json();
                if (Number(data.count) !== currentCount || Number(data.latest_id) !== currentLatestId) {
                    window.location.reload();
                }
            } catch (error) {
                console.error('Gagal memeriksa ulasan terbaru.', error);
            } finally {
                checking = false;
            }
        };

        window.setInterval(checkFeedback, 15000);
    })();
</script>

{{-- Fase 11 — lightbox foto ulasan --}}
<div id="feedback-photo-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/80 p-4">
    <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-800">
        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-700">
            <div>
                <p class="text-sm font-bold text-slate-800 dark:text-white">Foto Ulasan</p>
                <p id="feedback-photo-meta" class="text-xs text-slate-500 dark:text-slate-400"></p>
            </div>
            <button type="button" id="feedback-photo-close" class="rounded-lg px-2 py-1 text-slate-500 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700" aria-label="Tutup">
                <i class="fas fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="bg-slate-100 p-3 dark:bg-slate-900">
            <img id="feedback-photo-img" src="" alt="Foto ulasan" class="mx-auto max-h-[70vh] rounded-lg object-contain">
        </div>
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('feedback-photo-modal');
        const img = document.getElementById('feedback-photo-img');
        const meta = document.getElementById('feedback-photo-meta');
        if (!modal || !img) return;

        function close() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            img.src = '';
        }

        document.querySelectorAll('.js-feedback-photo').forEach(function (btn) {
            btn.addEventListener('click', function () {
                img.src = btn.dataset.photo || '';
                meta.textContent = btn.dataset.meta || '';
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });
        });

        document.getElementById('feedback-photo-close').addEventListener('click', close);
        modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    })();
</script>
@endsection

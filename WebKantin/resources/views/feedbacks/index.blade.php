@extends('layouts.admin')

@section('title', 'Feedback')
@section('page-title', 'Customer Feedback')
@section('page-subtitle', 'Manage customer reviews and ratings')

@section('content')
<div class="space-y-6 animate-fade-in-up">

    {{-- Header --}}
    <div class="flex items-center justify-between animate-fade-in-left">
        <p class="text-slate-600 dark:text-slate-400 text-sm">Total: <span class="text-purple-600 dark:text-purple-400 font-bold text-lg">{{ $feedbacks->total() }}</span> Feedbacks</p>
    </div>

    {{-- Table Card --}}
    <div class="admin-panel overflow-hidden rounded-2xl shadow-sm transition-colors duration-300 ease-in-out animate-fade-in-up anim-delay-1">
        @if($feedbacks->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900/40 dark:text-slate-300">
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">ID</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">User</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Kantin</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Pesanan</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Message</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Gambar</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Rating</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Status</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Date</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @foreach($feedbacks as $feedback)
                        <tr class="border-b border-slate-200 bg-white text-slate-900 transition-colors duration-200 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900/30 dark:text-white dark:hover:bg-slate-800/40">
                            <td class="py-4 px-6 font-bold text-purple-600 dark:text-purple-400">#{{ $feedback->id }}</td>
                            <td class="py-4 px-6"><p class="font-semibold text-slate-900 dark:text-white">{{ $feedback->user_name }}</p></td>
                            <td class="py-4 px-6">
                                @if($feedback->kantin)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                                        <i class="fas fa-store text-[10px]"></i>{{ $feedback->kantin->nama }}
                                    </span>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500 text-xs italic">—</span>
                                @endif
                            </td>
                            <td class="py-4 px-6">
                                @if($feedback->transaksi_id)
                                    <a href="{{ route('transaksis.index') }}#order-{{ $feedback->transaksi_id }}" class="text-xs font-mono font-bold text-blue-600 dark:text-blue-400 hover:underline">
                                        #{{ $feedback->transaksi_id }}
                                    </a>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500 text-xs italic">—</span>
                                @endif
                            </td>
                            <td class="max-w-xs truncate py-4 px-6 text-sm text-slate-600 dark:text-slate-400">{{ Str::limit($feedback->message, 50) }}</td>
                            {{-- Fase 11 — thumbnail foto ulasan, klik untuk lightbox --}}
                            <td class="py-4 px-6">
                                @if($feedback->hasFeedbackImage())
                                    <button type="button"
                                            class="js-feedback-photo group relative block w-16 h-16 overflow-hidden rounded-lg ring-1 ring-slate-200 transition hover:ring-2 hover:ring-blue-500 dark:ring-slate-600"
                                            data-photo="{{ $feedback->feedbackImageUrl() }}"
                                            data-meta="{{ $feedback->user_name }} • {{ $feedback->created_at?->format('d M Y H:i') }}">
                                        <img src="{{ $feedback->feedbackImageUrl() }}"
                                             alt="Foto ulasan {{ $feedback->user_name }}"
                                             loading="lazy"
                                             class="w-16 h-16 object-cover transition duration-200 group-hover:scale-105">
                                        <span class="absolute inset-0 hidden items-center justify-center bg-slate-900/40 text-white group-hover:flex">
                                            <i class="fas fa-magnifying-glass-plus text-sm"></i>
                                        </span>
                                    </button>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500 text-xs italic">Tidak ada gambar</span>
                                @endif
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-0.5">
                                    @for($i = 1; $i <= 5; $i++)
                                        @if($i <= $feedback->rating)
                                            <i class="fas fa-star text-amber-500 dark:text-yellow-400 text-xs"></i>
                                        @else
                                            <i class="far fa-star text-slate-300 dark:text-slate-600 text-xs"></i>
                                        @endif
                                    @endfor
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                @if($feedback->is_approved)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400"><i class="fas fa-check-circle"></i>APPROVED</span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-700 dark:bg-yellow-950/30 dark:text-yellow-400"><i class="fas fa-clock"></i>PENDING</span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-sm text-slate-600 dark:text-slate-400">{{ $feedback->created_at ? $feedback->created_at->format('d M, H:i') : 'N/A' }}</td>
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <form action="{{ route('feedbacks.toggleApprove', $feedback->id) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="inline-flex items-center justify-center w-9 h-9 rounded-lg {{ $feedback->is_approved ? 'bg-amber-50 text-amber-600 hover:bg-amber-100 dark:bg-yellow-500/10 dark:text-yellow-400 dark:hover:bg-yellow-500/20' : 'bg-blue-50 text-blue-600 hover:bg-blue-100 dark:bg-blue-500/10 dark:text-blue-400 dark:hover:bg-blue-500/20' }} transition-all" title="{{ $feedback->is_approved ? 'Revoke' : 'Approve' }}">
                                            <i class="fas {{ $feedback->is_approved ? 'fa-times' : 'fa-check' }}"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('feedbacks.destroy', $feedback->id) }}" method="POST" onsubmit="return confirm('Delete this feedback?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20 transition-all" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-200 dark:border-slate-700/50 bg-slate-50 dark:bg-slate-900/50">
                {{ $feedbacks->links() }}
            </div>
        @else
            <div class="text-center py-24 animate-scale-in">
                <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-slate-100 dark:bg-slate-800/50 mb-6">
                    <i class="fas fa-star text-slate-400 dark:text-slate-600 text-5xl"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-800 dark:text-white mb-2">No Feedback Yet</h3>
                <p class="text-slate-600 dark:text-slate-400 mb-6 max-w-sm mx-auto">Customer feedback will appear here once they submit reviews.</p>
            </div>
        @endif
    </div>
</div>

{{-- Fase 11 — lightbox foto ulasan --}}
<div id="feedback-photo-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/80 p-4">
    <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-800">
        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-700">
            <div>
                <p class="text-sm font-bold text-slate-800 dark:text-white">Foto Ulasan</p>
                <p id="feedback-photo-meta" class="text-xs text-slate-500 dark:text-slate-400"></p>
            </div>
            <button type="button" id="feedback-photo-close" class="rounded-lg px-2 py-1 text-slate-500 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700">
                <i class="fas fa-xmark"></i>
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
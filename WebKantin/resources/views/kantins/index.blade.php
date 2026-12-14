@extends('layouts.admin')

@section('title', 'Kantins')
@section('page-title', 'Kantin Management')
@section('page-subtitle', 'Manage all canteen stores')

@section('content')
<div class="space-y-6 animate-fade-in-up">

    {{-- Header --}}
    <div class="flex items-center justify-between animate-fade-in-left">
        <p class="text-slate-600 dark:text-slate-400 text-sm">Total: <span class="text-blue-600 dark:text-blue-400 font-bold text-lg">{{ $kantins->total() }}</span> Kantins</p>
        <a href="{{ route('kantins.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 dark:from-blue-600 dark:to-blue-600 text-white font-semibold rounded-lg shadow-md hover:shadow-lg hover:from-blue-600 hover:to-blue-700 dark:hover:from-blue-500 dark:hover:to-blue-500 transition-all">
            <i class="fas fa-plus"></i>Add New Kantin
        </a>
    </div>

    {{-- Table Card --}}
    <div class="admin-panel overflow-hidden rounded-2xl shadow-sm transition-colors duration-300 ease-in-out animate-fade-in-up anim-delay-1">
        @if($kantins->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900/40 dark:text-slate-300">
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">ID</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Image</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Name</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Description</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Rating</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Status</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Menus</th>
                            <th class="py-4 px-6 text-left text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @foreach($kantins as $kantin)
                        <tr class="border-b border-slate-200 bg-white text-slate-900 transition-colors duration-200 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900/30 dark:text-white dark:hover:bg-slate-800/40">
                            <td class="py-4 px-6 font-bold text-blue-600 dark:text-blue-400">#{{ $kantin->id }}</td>
                            <td class="py-4 px-6">
                                <div class="relative">
                                    <img src="{{ $kantin->gambar ?? 'https://via.placeholder.com/60' }}"
                                         alt="{{ $kantin->nama }}"
                                         class="h-14 w-auto max-w-[3.5rem] object-contain">
                                </div>
                            </td>
                            <td class="py-4 px-6"><p class="font-semibold text-slate-800 dark:text-white">{{ $kantin->nama }}</p></td>
                            <td class="py-4 px-6 text-slate-600 dark:text-slate-400 text-sm max-w-xs truncate">{{ Str::limit($kantin->deskripsi, 60) }}</td>
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 dark:bg-yellow-950/30 border border-amber-200 dark:border-yellow-500/20 w-fit">
                                    <i class="fas fa-star text-amber-500 dark:text-yellow-400 text-xs"></i>
                                    <span class="text-amber-700 dark:text-yellow-200 font-bold text-sm">{{ number_format($kantin->rating, 1) }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                @if($kantin->is_open)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400"><i class="fas fa-check-circle"></i>OPEN</span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400"><i class="fas fa-times-circle"></i>CLOSED</span>
                                @endif
                            </td>
                            <td class="py-4 px-6">
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-500/30">
                                    {{ $kantin->menus_count }} Items
                                </span>
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route('kantins.edit', $kantin) }}" class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 dark:bg-blue-500/10 dark:text-blue-400 dark:hover:bg-blue-500/20 transition-all scale-90" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('kantins.destroy', $kantin) }}" method="POST" onsubmit="return confirm('Delete this Kantin?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20 transition-all scale-90" title="Delete">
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
                {{ $kantins->links() }}
            </div>
        @else
            <div class="text-center py-20 animate-scale-in">
                <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-slate-100 dark:bg-slate-800/50 mb-6">
                    <i class="fas fa-store text-slate-400 dark:text-slate-600 text-5xl"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-800 dark:text-white mb-2">No Kantins Found</h3>
                <p class="text-slate-600 dark:text-slate-400 mb-6 max-w-sm mx-auto">Start by adding your first canteen outlet to the system.</p>
                <a href="{{ route('kantins.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 dark:from-blue-600 dark:to-blue-600 text-white font-semibold rounded-lg shadow-md hover:shadow-lg dark:hover:from-blue-500 dark:hover:to-blue-500 transition-all">
                    <i class="fas fa-plus"></i>Create First Kantin
                </a>
            </div>
        @endif
    </div>
</div>
@endsection

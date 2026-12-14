{{-- ═══════════════════════════════════════════════════════════════════
     SIDEBAR ADMIN
     • Desktop  : kolom tetap 64 (w-64), menempel penuh tinggi layar.
     • Mobile   : drawer yang bisa ditutup/buka (tombol hamburger di topbar).
     • Semua warna punya pasangan light/dark → tidak ada teks yang tenggelam.
════════════════════════════════════════════════════════════════════ --}}
@php
    // Fase 5.4 — pemilik kantin (bukan admin) hanya boleh melihat papan
    // pesanannya sendiri. Menu admin disembunyikan agar tidak kena 403.
    $__user = Auth::user();
    $__adminEmail = strtolower(trim((string) config('finance.admin_email')));
    $__isAdmin = $__user && $__adminEmail !== ''
        && strtolower(trim((string) $__user->email)) === $__adminEmail;
    $__isKantinOwner = $__user && ! $__isAdmin
        && \App\Models\Kantin::where('user_id', $__user->id)->exists();
@endphp
<aside
    id="admin-sidebar"
    aria-label="Navigasi admin"
    class="fixed inset-y-0 left-0 z-40 flex h-screen w-72 max-w-[85vw] shrink-0 -translate-x-full flex-col
           border-r border-gray-200 bg-white transition-transform duration-300 ease-luxe
           dark:border-slate-800 dark:bg-slate-900
           lg:static lg:z-20 lg:w-64 lg:max-w-none lg:translate-x-0"
>
    {{-- Logo --}}
    <div class="flex items-center justify-between gap-2 border-b border-gray-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <a href="{{ $__isKantinOwner ? route('kantin.dashboard') : route('dashboard') }}" class="group flex min-w-0 items-center gap-3 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            {{-- Logo tampil apa adanya: tanpa kotak/gradient/bingkai berwarna --}}
            @if(!empty($logoUrl))
                <img src="{{ $logoUrl }}" alt="Logo {{ $appName ?? 'Kantinku' }}" class="h-10 w-auto max-w-[3rem] shrink-0 object-contain transition-transform duration-300 group-hover:scale-[1.03]">
            @else
                <img src="{{ asset('images/logo-kantiku.png') }}" alt="Logo Kantiku" class="h-10 w-auto max-w-[3rem] shrink-0 object-contain transition-transform duration-300 group-hover:scale-[1.03]">
            @endif
            <div class="min-w-0">
                <h1 class="logo-font truncate text-base font-bold tracking-tight text-gray-900 dark:text-white">{{ $appName ?? 'Kantinku' }}</h1>
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-slate-400">{{ ($__isKantinOwner ?? false) ? 'Panel Kantin' : 'Admin Panel' }}</p>
            </div>
        </a>

        {{-- Tutup drawer (mobile) --}}
        <button
            type="button"
            onclick="document.getElementById('sidebar-backdrop')?.click()"
            class="ds-topbar-icon lg:hidden"
            aria-label="Tutup menu"
        >
            <i class="fas fa-xmark"></i>
        </button>
    </div>

    {{-- Navigasi --}}
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Navigasi utama">
        @php
            $links = $__isKantinOwner
                ? [
                    ['route'=>'kantin.dashboard', 'icon'=>'fas fa-bell-concierge', 'label'=>'Pesanan Kantin'],
                ]
                : [
                    ['route'=>'dashboard',          'icon'=>'fas fa-gauge-high',    'label'=>'Dashboard'],
                    ['route'=>'kantins.index',      'icon'=>'fas fa-store',         'label'=>'Kantins'],
                    ['route'=>'menus.index',        'icon'=>'fas fa-utensils',      'label'=>'Menus'],
                    ['route'=>'transaksis.index',   'icon'=>'fas fa-receipt',       'label'=>'Transactions'],
                    ['route'=>'kantin.dashboard',   'icon'=>'fas fa-bell-concierge','label'=>'Pesanan Kantin'],
                    ['route'=>'admin.strikes.index','icon'=>'fas fa-triangle-exclamation','label'=>'Strikes'],
                    ['route'=>'admin.users.index',  'icon'=>'fas fa-users-gear',    'label'=>'Akun'],
                    ['route'=>'admin.simulator.index','icon'=>'fas fa-bolt',         'label'=>'Simulator'],
                    ['route'=>'admin.refunds.index','icon'=>'fas fa-rotate-left',   'label'=>'Refunds'],
                    ['route'=>'feedbacks.index',    'icon'=>'fas fa-star',          'label'=>'Feedback'],
                    ['route'=>'admin.maintenance.index','icon'=>'fas fa-broom',      'label'=>'Maintenance'],
                    ['route'=>'settings.index',     'icon'=>'fas fa-gear',          'label'=>'Settings'],
                ];
        @endphp

        <p class="px-3 pb-2 pt-1 text-[10px] font-bold uppercase tracking-[0.16em] text-gray-400 dark:text-slate-500">Menu</p>

        @foreach($links as $link)
            @php
                $active = request()->routeIs($link['route']) || request()->routeIs(str_replace('.index', '.', $link['route']).'*');
            @endphp
            <a href="{{ route($link['route']) }}"
               @if($active) aria-current="page" @endif
               class="group relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold
                      transition-colors duration-200
                      focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-1
                      {{ $active
                          ? 'bg-primary-50 text-primary-800 ring-1 ring-inset ring-primary-100 dark:bg-primary-900/30 dark:text-primary-100 dark:ring-primary-800/60'
                          : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                @if($active)
                    <span class="absolute left-0 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r-full bg-primary-600 dark:bg-primary-300" aria-hidden="true"></span>
                @endif
                <i class="{{ $link['icon'] }} w-5 shrink-0 text-center text-[15px] transition-colors duration-200 {{ $active ? 'text-primary-600 dark:text-primary-300' : 'text-gray-400 group-hover:text-primary-600 dark:text-slate-500 dark:group-hover:text-primary-300' }}"></i>
                <span class="truncate">{{ $link['label'] }}</span>
                @if($active)
                    <span class="ml-auto h-1.5 w-1.5 shrink-0 rounded-full bg-primary-500 dark:bg-primary-300" aria-hidden="true"></span>
                @endif
            </a>
        @endforeach
    </nav>

    {{-- Kartu user di bawah --}}
    <div class="border-t border-gray-200 p-3 dark:border-slate-800">
        <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 transition-colors dark:border-slate-700 dark:bg-slate-800/60">
            @if($avatarUrl)
                <img src="{{ $avatarUrl }}" alt="{{ Auth::user()->name }}" class="h-9 w-9 shrink-0 rounded-full object-cover">
            @else
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-primary-700 to-primary-500 text-sm font-bold text-white">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </div>
            @endif
            <div class="min-w-0 flex-1">
                <p class="truncate text-xs font-bold text-gray-900 dark:text-slate-100">{{ Auth::user()->name }}</p>
                <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-gray-500 dark:text-slate-400">{{ ($__isKantinOwner ?? false) ? 'Kantin' : 'Admin' }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg p-1.5 text-gray-400 transition-colors hover:bg-rose-50 hover:text-rose-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-400 dark:text-slate-500 dark:hover:bg-rose-950/40 dark:hover:text-rose-400" title="Logout" aria-label="Logout">
                    <i class="fas fa-sign-out-alt text-sm"></i>
                </button>
            </form>
        </div>
    </div>
</aside>

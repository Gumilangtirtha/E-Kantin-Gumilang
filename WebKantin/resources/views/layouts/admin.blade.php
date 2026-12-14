<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{--
        FASE 14 — Anti-flicker.
        Skrip kecil (blocking) di <head> memasang kelas tema SEBELUM frame
        pertama digambar, jadi tidak ada kedipan tema terang → gelap saat
        halaman di-refresh. Pembacaan storage diberi fallback ke `theme`
        (key layout lama) dan ke preferensi sistem.
    --}}
    <script>
        (function () {
            try {
                var modern = localStorage.getItem('eKantinTheme');
                var legacy = localStorage.getItem('theme');
                var isDark = modern
                    ? modern === 'night'
                    : (legacy ? legacy === 'dark'
                        : window.matchMedia('(prefers-color-scheme: dark)').matches);

                var root = document.documentElement;
                root.classList.toggle('dark', isDark);
                root.style.colorScheme = isDark ? 'dark' : 'light';

                document.addEventListener('DOMContentLoaded', function () {
                    document.body.classList.toggle('dark', isDark);
                    var toggle = document.getElementById('theme-toggle');
                    if (toggle) toggle.checked = isDark;
                });
            } catch (e) { /* storage diblokir: pakai tema default */ }
        })();
    </script>
    <title>{{ config('app.name', 'E-Kantin') }} — @yield('title', 'Dashboard')</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=orbitron:400,700,900|inter:400,500,600,700|quicksand:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        .logo-font { font-family: 'Orbitron', sans-serif; }
        .anime-font { font-family: 'Quicksand', sans-serif; }

        .glass-card { background: rgba(255,255,255,0.92); backdrop-filter: blur(12px); border: 1px solid rgba(222,231,228,0.9); box-shadow: 0 8px 30px rgba(15,23,42,0.06); }
        .dark .glass-card, body.dark .glass-card { background: rgba(2,6,23,0.88); border-color: rgba(51,65,85,0.85); box-shadow: 0 12px 32px rgba(0,0,0,0.45); }
        .content-card { background: rgba(255,255,255,0.96); border: 1px solid rgba(222,231,228,0.9); box-shadow: 0 18px 40px -24px rgba(15,23,42,0.22), 0 6px 14px -8px rgba(15,23,42,0.08); border-radius: 1.25rem; }
        .dark .content-card, body.dark .content-card { background: rgba(15,23,42,0.9); border-color: rgba(51,65,85,0.9); }

        /* ── Input: style dipusatkan di resources/css/app.css (.ds-field,
           .admin-form-input) supaya konsisten light/dark tanpa !important ── */

        @keyframes fadeInUp { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
        @keyframes fadeInLeft { from{opacity:0;transform:translateX(-16px)} to{opacity:1;transform:translateX(0)} }
        @keyframes scaleIn { from{opacity:0;transform:scale(.97)} to{opacity:1;transform:scale(1)} }
        .animate-fade-in-up { animation:fadeInUp .45s ease-out both; }
        .animate-fade-in-left { animation:fadeInLeft .45s ease-out both; }
        .animate-scale-in { animation:scaleIn .35s ease-out both; }
        .anim-delay-1 { animation-delay:.08s; } .anim-delay-2 { animation-delay:.16s; } .anim-delay-3 { animation-delay:.24s; }

        .btn-anime { display:inline-flex; align-items:center; justify-content:center; gap:.5rem; padding:.625rem 1.1rem; border-radius:.875rem; font-weight:600; font-size:.875rem; border:1px solid transparent; cursor:pointer; transition:transform .18s ease, background-color .18s ease, box-shadow .18s ease; text-decoration:none; }
        .btn-anime:hover { transform:translateY(-1px); box-shadow:0 10px 22px -14px rgba(15,23,42,.45); }
        .btn-anime:active { transform:translateY(0); }
        .btn-anime:focus-visible { outline:none; box-shadow:0 0 0 4px rgba(59,130,246,0.20); }
        .btn-sky { background:linear-gradient(135deg,#1d4ed8 0%,#2563eb 55%,#3b82f6 100%); color:#fff; box-shadow:0 10px 24px -16px rgba(37,99,235,.75); }
        .btn-sky:hover { background:linear-gradient(135deg,#1e3a8a 0%,#1d4ed8 55%,#2563eb 100%); }
        .btn-rose { background:#e11d48; color:#fff; box-shadow:0 6px 16px rgba(225,29,72,0.2); }
        .btn-rose:hover { background:#be123c; }
        .btn-emerald { background:#059669; color:#fff; box-shadow:0 6px 16px rgba(5,150,105,0.22); }
        .btn-emerald:hover { background:#047857; }
        .btn-amber { background:#d97706; color:#fff; box-shadow:0 6px 16px rgba(217,119,6,0.2); }
        .btn-amber:hover { background:#b45309; }

        .btn-icon { display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; border-radius:.7rem; border:1px solid transparent; cursor:pointer; transition:all .2s; color:#fff; font-size:.8rem; }
        .btn-icon:hover { transform:translateY(-1px); filter:brightness(.97); }
        .btn-icon-sky { background:#2563eb; } .btn-icon-rose { background:#e11d48; } .btn-icon-emerald { background:#059669; } .btn-icon-amber { background:#d97706; }

        .table-anime { width:100%; border-collapse:separate; border-spacing:0; }
        .table-anime thead { background:#f8fafc; }
        .dark .table-anime thead, body.dark .table-anime thead { background:rgba(2,6,23,0.9); }
        .table-anime th { padding:.8rem 1rem; text-align:left; font-size:.7rem; color:#64748b; text-transform:uppercase; letter-spacing:.08em; font-weight:700; border-bottom:1px solid #e2e8f0; }
        .dark .table-anime th, body.dark .table-anime th { color:#94a3b8; border-bottom-color:#334155; }
        .table-anime td { padding:.85rem 1rem; border-bottom:1px solid #f1f5f9; color:#334155; font-size:.875rem; vertical-align:middle; }
        .dark .table-anime td, body.dark .table-anime td { color:#cbd5e1; border-bottom-color:#334155; }
        .table-anime tbody tr { transition:background-color .16s ease; }
        .table-anime tbody tr:hover { background:#eff6ff; }
        .table-anime tbody tr:last-child td { border-bottom:0; }
        .dark .table-anime tbody tr:hover, body.dark .table-anime tbody tr:hover { background:rgba(37,99,235,0.10); }

        .badge { padding:.28rem .7rem; border-radius:9999px; font-size:.72rem; font-weight:700; display:inline-flex; align-items:center; gap:.375rem; border:1px solid transparent; white-space:nowrap; }
        .badge-pending { background:#FEF3C7; color:#B45309; border-color:#FDE68A; }
        .badge-proses { background:#DBEAFE; color:#1D4ED8; border-color:#BFDBFE; }
        .badge-selesai { background:#D1FAE5; color:#047857; border-color:#A7F3D0; }
        .badge-batal { background:#FFE4E6; color:#BE123C; border-color:#FECDD3; }
        .dark .badge-pending, body.dark .badge-pending { background:rgba(180,83,9,.22); color:#FCD34D; border-color:rgba(245,158,11,.32); }
        .dark .badge-proses, body.dark .badge-proses { background:rgba(29,78,216,.24); color:#93C5FD; border-color:rgba(59,130,246,.32); }
        .dark .badge-selesai, body.dark .badge-selesai { background:rgba(4,120,87,.24); color:#6EE7B7; border-color:rgba(16,185,129,.32); }
        .dark .badge-batal, body.dark .badge-batal { background:rgba(190,18,60,.24); color:#FDA4AF; border-color:rgba(244,63,94,.32); }

        .admin-panel { background: rgba(255,255,255,0.96); border: 1px solid rgba(222,231,228,0.9); box-shadow: 0 18px 40px -24px rgba(15,23,42,0.22), 0 6px 14px -8px rgba(15,23,42,0.08); backdrop-filter: blur(10px); }
        .dark .admin-panel, body.dark .admin-panel { background: rgba(15,23,42,0.92); border-color: rgba(51,65,85,0.9); box-shadow: 0 22px 44px -28px rgba(0,0,0,0.85), inset 0 1px 0 rgba(255,255,255,0.04); }
        .admin-table-head { background: #f8fafc; color: #64748b; }
        .dark .admin-table-head, body.dark .admin-table-head { background: rgba(2,6,23,0.9); color: #94a3b8; }
        .admin-action-btn { display:inline-flex; align-items:center; justify-content:center; border-radius:.75rem; border:1px solid #e2e8f0; background:#fff; color:#334155; transition:all .18s ease; }
        .admin-action-btn:hover { background:#eff6ff; border-color:#bfdbfe; }
        .dark .admin-action-btn, body.dark .admin-action-btn { background:rgba(30,41,59,0.9); color:#e2e8f0; border-color:#334155; }
        .dark .admin-action-btn:hover, body.dark .admin-action-btn:hover { background:rgba(51,65,85,0.9); }

        .toggle-label { position:relative; display:inline-block; width:52px; height:28px; background:#cbd5e1; border-radius:9999px; cursor:pointer; transition:all .25s ease; }
        .dark .toggle-label, body.dark .toggle-label { background:#334155; }
        .toggle-label::after { content:''; position:absolute; top:3px; left:3px; width:22px; height:22px; background:#fff; border-radius:50%; transition:transform .25s ease; box-shadow:0 2px 6px rgba(15,23,42,.2); }
        #theme-toggle:checked + .toggle-label { background:#2563eb; }
        #theme-toggle:checked + .toggle-label::after { transform:translateX(24px); }

        .toast-notification { position:fixed; top:1.25rem; right:1.25rem; z-index:9999; padding:1rem 1.25rem; border-radius:1rem; transform:translateX(120%); opacity:0; transition:all .35s ease; max-width:24rem; }
        .toast-notification.show { transform:translateX(0); opacity:1; }
        .main-scroll::-webkit-scrollbar { width:6px; }
        .main-scroll::-webkit-scrollbar-track { background:transparent; }
        .main-scroll::-webkit-scrollbar-thumb { background:rgba(100,116,139,0.35); border-radius:3px; }
    </style>
</head>

<body class="min-h-screen bg-slate-50 text-slate-800 antialiased transition-colors duration-300 ease-in-out dark:bg-slate-950 dark:text-slate-100">
    @php
        $layoutSettings = \App\Models\Setting::query()
            ->whereIn('key', ['admin_avatar', 'app_logo', 'app_name'])
            ->pluck('value', 'key');

        $resolvePublicAsset = function (?string $path): ?string {
            if (empty($path)) {
                return null;
            }

            if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://', '//'])) {
                return $path;
            }

            $normalized = ltrim($path, '/');
            if (\Illuminate\Support\Str::startsWith($normalized, 'public/')) {
                $normalized = substr($normalized, strlen('public/'));
            }

            return \Illuminate\Support\Facades\Storage::disk('public')->exists($normalized)
                ? asset('storage/' . $normalized)
                : null;
        };

        $avatar = Auth::user()->photo_profile
            ?: $layoutSettings->get('admin_avatar')
            ?: Auth::user()->avatar;
        $avatarUrl = $resolvePublicAsset($avatar);

        $logo = $layoutSettings->get('app_logo');
        $logoUrl = $resolvePublicAsset($logo);
        $appName = $layoutSettings->get('app_name') ?: 'E-Kantin';
    @endphp

    <div class="theme-shell relative flex min-h-screen bg-slate-50 transition-colors duration-300 ease-in-out dark:bg-slate-950">
        <div class="pointer-events-none absolute inset-0 z-0 bg-[radial-gradient(ellipse_at_top,_rgba(13,148,136,0.08),_transparent_55%),radial-gradient(ellipse_at_bottom_right,_rgba(59,130,246,0.06),_transparent_45%)] dark:bg-[radial-gradient(ellipse_at_top,_rgba(45,212,191,0.08),_transparent_45%),radial-gradient(ellipse_at_bottom_right,_rgba(59,130,246,0.08),_transparent_40%)]"></div>

        <script>
            /*
             * FASE 14 — kelas tema sudah dipasang di <head> (anti-flicker).
             * Di sini hanya sinkronisasi kontrol tanpa animasi.
             */
            if (window.ekCommitTheme) {
                window.ekCommitTheme(window.ekIsDarkTheme());
            }
        </script>

        <!-- Decorative background kept subtle for enterprise readability -->

        <div id="order-toast" class="toast-notification glass-card" style="z-index: 9999;">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 shrink-0 rounded-full bg-gradient-to-br from-amber-400 to-rose-500 flex items-center justify-center">
                    <i class="fas fa-bell text-white"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p id="toast-title" class="text-sm font-bold text-slate-800 dark:text-white">New Order!</p>
                    <p id="toast-message" class="truncate text-xs text-slate-500 dark:text-slate-400">A customer just placed an order</p>
                </div>
                <button onclick="closeToast()" class="shrink-0 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        @include('layouts.sidebar')

        {{-- Backdrop drawer sidebar (mobile/tablet) --}}
        <div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-950/60 backdrop-blur-sm lg:hidden"></div>

        <div id="main-scroll" class="main-scroll relative z-10 flex min-h-screen flex-1 flex-col items-stretch justify-start overflow-y-auto bg-transparent transition-colors duration-300 ease-in-out">
            {{-- TOPBAR: glassmorphism, blur & shadow naik saat halaman di-scroll --}}
            <header id="topbar" class="ds-topbar px-4 py-3 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            id="sidebar-toggle"
                            type="button"
                            class="ds-topbar-icon shrink-0 lg:hidden"
                            aria-label="Buka menu navigasi"
                            aria-controls="admin-sidebar"
                            aria-expanded="false"
                        >
                            <i class="fas fa-bars"></i>
                        </button>
                        <span class="hidden h-9 w-1 shrink-0 rounded-full bg-gradient-to-b from-primary-600 to-primary-400 sm:block"></span>
                        <div class="min-w-0">
                            <h1 class="truncate text-lg font-bold tracking-tight text-gray-900 transition-colors duration-300 sm:text-xl dark:text-white">
                                @yield('page-title', 'Dashboard')
                            </h1>
                            <p class="mt-0.5 truncate text-xs text-gray-500 transition-colors duration-300 sm:text-sm dark:text-slate-400">
                                @yield('page-subtitle', 'Welcome back, ' . Auth::user()->name)
                            </p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                        <div class="hidden items-center gap-2 rounded-btn border border-gray-200 bg-white/70 px-3 py-2 transition-colors duration-300 sm:flex dark:border-slate-700 dark:bg-slate-800/60">
                            <i class="fas fa-sun text-sm text-amber-500 dark:text-amber-300"></i>
                            <input type="checkbox" id="theme-toggle" class="hidden">
                            <label for="theme-toggle" class="toggle-label" aria-label="Toggle dark mode"></label>
                            <i class="fas fa-moon text-sm text-gray-400 dark:text-primary-300"></i>
                        </div>
                        <button id="bell-btn" class="ds-topbar-icon relative" aria-label="Notifikasi">
                            <i class="fas fa-bell"></i>
                            <span id="bell-dot" class="absolute right-2 top-2 hidden h-2 w-2 animate-pulse rounded-full bg-rose-500 ring-2 ring-white dark:ring-slate-900"></span>
                        </button>

                        @php
                            $topUser = Auth::user();
                            $topRole = $topUser->isPlatformAdmin()
                                ? 'Admin'
                                : ($topUser->role === \App\Models\User::ROLE_KANTIN ? 'Kantin' : ucfirst((string) $topUser->role));
                        @endphp

                        {{-- Fase 7 — dropdown Profil Saya + Logout --}}
                        <div class="relative" id="user-menu">
                            <button type="button"
                                    id="user-menu-button"
                                    aria-haspopup="true"
                                    aria-expanded="false"
                                    aria-controls="user-menu-panel"
                                    class="flex items-center gap-2 rounded-btn border border-gray-200 bg-white/80 py-1.5 pl-1.5 pr-2 shadow-soft-xs transition-colors duration-200 hover:border-primary-300 hover:bg-white dark:border-slate-700 dark:bg-slate-800/70 dark:hover:border-primary-700 dark:hover:bg-slate-800 sm:gap-3">
                                @if($avatarUrl)
                                    <img src="{{ $avatarUrl }}" alt="{{ $topUser->name }}" class="h-8 w-8 shrink-0 rounded-full object-cover">
                                @else
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-primary-700 to-primary-500 text-xs font-bold text-white">
                                        {{ strtoupper(substr($topUser->name, 0, 1)) }}
                                    </div>
                                @endif
                                <div class="hidden text-left md:block">
                                    <p class="max-w-[12rem] truncate text-xs font-bold text-gray-900 dark:text-white">{{ $topUser->name }}</p>
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-gray-500 dark:text-slate-400">{{ $topRole }}</p>
                                </div>
                                <i class="fas fa-chevron-down mr-1 hidden text-[10px] text-gray-400 transition-transform duration-200 md:block" id="user-menu-chevron"></i>
                            </button>

                            <div id="user-menu-panel"
                                 class="absolute right-0 z-50 mt-2 hidden w-64 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
                                <div class="border-b border-gray-100 px-4 py-3 dark:border-slate-800">
                                    <p class="truncate text-sm font-bold text-gray-900 dark:text-white">{{ $topUser->name }}</p>
                                    <p class="truncate text-xs text-gray-500 dark:text-slate-400">{{ $topUser->email }}</p>
                                    <span class="mt-1.5 inline-block rounded-full bg-primary-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-primary-700 dark:bg-primary-900/40 dark:text-primary-200">
                                        {{ $topRole }}
                                    </span>
                                </div>

                                <a href="{{ route('profile') }}"
                                   class="flex items-center gap-3 px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                    <i class="fas fa-user-circle w-4 text-center text-primary-600 dark:text-primary-300"></i>
                                    Profil Saya
                                </a>

                                @if($topUser->isPlatformAdmin())
                                    <a href="{{ route('settings.index') }}"
                                       class="flex items-center gap-3 px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <i class="fas fa-gear w-4 text-center text-gray-400"></i>
                                        Pengaturan Aplikasi
                                    </a>
                                @endif

                                <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-100 dark:border-slate-800">
                                    @csrf
                                    <button type="submit"
                                            class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm font-semibold text-rose-600 transition-colors hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40">
                                        <i class="fas fa-power-off w-4 text-center"></i>
                                        Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <div class="flex w-full min-h-full flex-1 flex-col gap-6 px-4 pb-6 pt-6 sm:px-6 lg:px-8">

            <main class="w-full flex-1">
                @yield('content')
            </main>

            <footer class="mt-auto w-full pb-4 pt-8 text-center text-sm text-slate-500 transition-colors duration-300 dark:text-slate-400">
                <div class="flex flex-col items-center gap-2">
                    <div class="flex items-center gap-2 text-xs">
                        <i class="fas fa-copyright"></i>
                        <span>{{ now()->year }} {{ $appName }}. All rights reserved.</span>
                    </div>
                    <p class="text-sm font-medium text-slate-600 dark:text-slate-300">
                        <i class="fas fa-code mr-1.5 text-blue-600 dark:text-blue-400"></i>
                        System Developed by <span class="font-semibold text-slate-800 dark:text-white">Gumilang Tirtha Perdana</span>
                    </p>
                    <div class="mt-1 flex items-center gap-4 text-[11px] text-slate-500 dark:text-slate-400">
                        <span><i class="fab fa-laravel mr-1"></i>Laravel</span>
                        <span><i class="fab fa-android mr-1"></i>Android</span>
                        <span><i class="fas fa-database mr-1"></i>MySQL</span>
                    </div>
                </div>
            </footer>

            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        /* ── Drawer sidebar (mobile) ─────────────────────────────── */
        const sidebar = document.getElementById('admin-sidebar');
        const sidebarToggle = document.getElementById('sidebar-toggle');
        const sidebarBackdrop = document.getElementById('sidebar-backdrop');

        const setSidebar = (open) => {
            if (!sidebar) return;
            sidebar.classList.toggle('-translate-x-full', !open);
            sidebar.classList.toggle('translate-x-0', open);
            sidebar.setAttribute('aria-hidden', open ? 'false' : 'true');
            if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (sidebarBackdrop) sidebarBackdrop.classList.toggle('hidden', !open);
            document.body.classList.toggle('overflow-hidden', open && window.innerWidth < 1024);
        };

        sidebarToggle?.addEventListener('click', () => {
            setSidebar(sidebar?.classList.contains('-translate-x-full') ?? true);
        });
        sidebarBackdrop?.addEventListener('click', () => setSidebar(false));
        sidebar?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setSidebar(false)));
        // Sinkronkan status awal dengan lebar layar (desktop = terbuka)
        setSidebar(window.innerWidth >= 1024);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') setSidebar(false);
        });
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) {
                if (sidebarBackdrop) sidebarBackdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        });

        const toggle = document.getElementById('theme-toggle');

        /* ── Topbar: glassmorphism intensif saat scroll ─────────────── */
        const scrollRoot = document.getElementById('main-scroll');
        const topbar = document.getElementById('topbar');

        const syncTopbar = () => {
            if (!topbar) return;
            const offset = Math.max(scrollRoot ? scrollRoot.scrollTop : 0, window.scrollY || 0);
            topbar.classList.toggle('is-scrolled', offset > 8);
        };

        if (scrollRoot) scrollRoot.addEventListener('scroll', syncTopbar, { passive: true });
        window.addEventListener('scroll', syncTopbar, { passive: true });
        syncTopbar();

        const applyTheme = (isDark, animate) => {
            /*
             * FASE 14 — tema kini diterapkan lewat helper global (app.js) yang
             * juga menjalankan animasi transisi 400 ms (View Transitions bila
             * tersedia). Tidak ada warna/ layout yang berubah.
             */
            if (window.ekApplyTheme) {
                window.ekApplyTheme(isDark, animate === true);
                return;
            }

            document.documentElement.classList.toggle('dark', isDark);
            document.body.classList.toggle('dark', isDark);
            if (toggle) toggle.checked = isDark;
            localStorage.setItem('eKantinTheme', isDark ? 'night' : 'day');
        };

        // Tema awal: tanpa animasi (mencegah "berkedip" setelah refresh).
        applyTheme(document.documentElement.classList.contains('dark'), false);

        if (toggle) {
            toggle.addEventListener('change', function() {
                applyTheme(this.checked, true);
            });
        }

        let lastOrderId = 0;
        const bellDot = document.getElementById('bell-dot');
        const toast = document.getElementById('order-toast');
        const toastTitle = document.getElementById('toast-title');
        const toastMsg = document.getElementById('toast-message');
        const isOrdersManagementPage = document.querySelector('[data-orders-polling]') !== null;

        async function checkNewOrders() {
            try {
                const res = await fetch('/api/check-new-orders');
                if (!res.ok) return;
                const data = await res.json();
                if (data.last_id && data.last_id > lastOrderId) {
                    lastOrderId = data.last_id;
                    if (bellDot && !isOrdersManagementPage) bellDot.classList.remove('hidden');
                    if (toast && !isOrdersManagementPage) {
                        toastTitle.textContent = '🔔 New Order #' + data.last_id;
                        toastMsg.textContent = data.message || 'A customer just placed an order!';
                        toast.classList.add('show');
                        setTimeout(closeToast, 6000);
                    }
                }
                if (data.pending_count !== undefined) {
                    const badge = document.getElementById('pending-badge');
                    if (badge) {
                        badge.textContent = data.pending_count;
                        badge.classList.toggle('hidden', data.pending_count === 0);
                    }
                }
            } catch (e) {
                // Silent fail
            }
        }

        window.closeToast = function() {
            if (toast) toast.classList.remove('show');
        };

        fetch('/api/check-new-orders')
            .then(r => r.json())
            .then(data => { if (data.last_id) lastOrderId = data.last_id; })
            .catch(() => {});

        setInterval(checkNewOrders, 10000);

        document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
            input.addEventListener('change', function() {
                const previewId = this.dataset.preview;
                const preview = document.getElementById(previewId);
                if (preview && this.files && this.files[0]) {
                    const reader = new FileReader();
                    reader.onload = e => { preview.src = e.target.result; preview.classList.remove('hidden'); };
                    reader.readAsDataURL(this.files[0]);
                }
            });
        });

        document.querySelectorAll('[data-calc-discount]').forEach(el => {
            const priceId = el.dataset.price;
            const discountId = el.dataset.discount;
            const resultId = el.dataset.result;
            el.addEventListener('input', function() {
                const price = parseFloat(document.getElementById(priceId)?.value) || 0;
                const disc = parseFloat(document.getElementById(discountId)?.value) || 0;
                const final = price - (price * disc / 100);
                const result = document.getElementById(resultId);
                if (result) result.textContent = 'Rp ' + final.toLocaleString('id-ID');
            });
        });

        // ── Fase 7: dropdown user (Profil Saya & Logout) ─────────────────
        const userMenu = document.getElementById('user-menu');
        const userMenuButton = document.getElementById('user-menu-button');
        const userMenuPanel = document.getElementById('user-menu-panel');
        const userMenuChevron = document.getElementById('user-menu-chevron');

        if (userMenu && userMenuButton && userMenuPanel) {
            const setUserMenu = (open) => {
                userMenuPanel.classList.toggle('hidden', !open);
                userMenuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (userMenuChevron) {
                    userMenuChevron.classList.toggle('rotate-180', open);
                }
            };

            userMenuButton.addEventListener('click', (event) => {
                event.stopPropagation();
                setUserMenu(userMenuPanel.classList.contains('hidden'));
            });

            document.addEventListener('click', (event) => {
                if (!userMenu.contains(event.target)) {
                    setUserMenu(false);
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    setUserMenu(false);
                }
            });
        }
    });
    </script>
</body>
</html>
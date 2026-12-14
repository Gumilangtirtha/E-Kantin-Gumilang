<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'WebKantin') }} — @yield('title', 'Dashboard')</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=orbitron:400,700,900|inter:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Tailwind -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

    <!-- FASE 14 — anti-flicker: tema dipasang SEBELUM frame pertama -->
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

    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; }
        .logo-font { font-family: 'Orbitron', sans-serif; }

        /* ═══════════════════════════════════════
           ANIMATED BACKGROUND BLOBS
           ═══════════════════════════════════════ */
        @keyframes blob1 { 0%,100%{transform:translate(0,0) scale(1)} 33%{transform:translate(120px,-60px) scale(1.1)} 66%{transform:translate(-40px,80px) scale(.95)} }
        @keyframes blob2 { 0%,100%{transform:translate(0,0) scale(1)} 50%{transform:translate(-100px,60px) scale(1.15)} }
        @keyframes blob3 { 0%,100%{transform:translate(0,0) scale(1)} 50%{transform:translate(80px,-80px) scale(1.1)} }
        .bg-blob { position:fixed; border-radius:50%; filter:blur(120px); opacity:.15; pointer-events:none; z-index:0; }
        .dark .bg-blob { opacity:.25; }
        .bg-blob-1 { width:600px;height:600px;top:-150px;left:-150px; background:linear-gradient(135deg,#2563eb,#3b82f6); animation:blob1 25s ease-in-out infinite; }
        .bg-blob-2 { width:500px;height:500px;bottom:-100px;right:-100px; background:linear-gradient(135deg,#ec4899,#8b5cf6); animation:blob2 22s ease-in-out infinite; }
        .bg-blob-3 { width:400px;height:400px;top:40%;left:40%; background:linear-gradient(135deg,#3b82f6,#2563eb); animation:blob3 20s ease-in-out infinite; }

        /* ═══════════════════════════════════════
           INPUT STYLES (LIGHT & DARK MODE)
           ═══════════════════════════════════════ */
        .input-neon {
            background: #ffffff !important;
            color: #0f172a !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: .5rem; padding: .625rem .875rem; transition: all .25s; outline: none;
        }
        html.dark .input-neon {
            background: #1e293b !important;
            color: #f1f5f9 !important;
            border: 1px solid #334155 !important;
        }
        .input-neon::placeholder { color: #94a3b8; }
        html.dark .input-neon::placeholder { color: #64748b; }
        .input-neon:focus { border-color: #2563eb !important; box-shadow: 0 0 0 3px rgba(6,182,212,.25), 0 0 12px rgba(6,182,212,.15) !important; }

        /* ═══════════════════════════════════════
           BUTTON STYLES — COLORFUL NEON
           ═══════════════════════════════════════ */
        .btn-base { display:inline-flex; align-items:center; justify-content:center; padding:.625rem 1.25rem; border-radius:.5rem; font-weight:600; font-size:.875rem; color:#fff; border:none; cursor:pointer; transition:all .3s; text-decoration:none; }
        .btn-base:hover { transform:translateY(-2px); } .btn-base:active { transform:translateY(0); }
        
        .btn-neon-cyan { display:inline-flex; align-items:center; justify-content:center; padding:.625rem 1.25rem; border-radius:.5rem; font-weight:600; font-size:.875rem; background:linear-gradient(135deg,#2563eb,#3b82f6); color:#fff; border:none; cursor:pointer; transition:all .3s; text-decoration:none; box-shadow:0 0 12px rgba(6,182,212,.3); }
        .btn-neon-cyan:hover { transform:translateY(-2px); box-shadow:0 0 24px rgba(6,182,212,.5); }
        .btn-neon-pink { display:inline-flex; align-items:center; justify-content:center; padding:.625rem 1.25rem; border-radius:.5rem; font-weight:600; font-size:.875rem; background:linear-gradient(135deg,#ec4899,#8b5cf6); color:#fff; border:none; cursor:pointer; transition:all .3s; text-decoration:none; box-shadow:0 0 12px rgba(236,72,153,.3); }
        .btn-neon-pink:hover { transform:translateY(-2px); box-shadow:0 0 24px rgba(236,72,153,.5); }
        .btn-neon-lime { display:inline-flex; align-items:center; justify-content:center; padding:.625rem 1.25rem; border-radius:.5rem; font-weight:600; font-size:.875rem; background:linear-gradient(135deg,#84cc16,#22c55e); color:#fff; border:none; cursor:pointer; transition:all .3s; text-decoration:none; box-shadow:0 0 12px rgba(132,204,22,.3); }
        .btn-neon-lime:hover { transform:translateY(-2px); box-shadow:0 0 24px rgba(132,204,22,.5); }
        .btn-neon-yellow { display:inline-flex; align-items:center; justify-content:center; padding:.625rem 1.25rem; border-radius:.5rem; font-weight:600; font-size:.875rem; background:linear-gradient(135deg,#f59e0b,#f97316); color:#fff; border:none; cursor:pointer; transition:all .3s; text-decoration:none; box-shadow:0 0 12px rgba(245,158,11,.3); }
        .btn-neon-yellow:hover { transform:translateY(-2px); box-shadow:0 0 24px rgba(245,158,11,.5); }
        .btn-neon-purple { display:inline-flex; align-items:center; justify-content:center; padding:.625rem 1.25rem; border-radius:.5rem; font-weight:600; font-size:.875rem; background:linear-gradient(135deg,#8b5cf6,#a855f7); color:#fff; border:none; cursor:pointer; transition:all .3s; text-decoration:none; box-shadow:0 0 12px rgba(139,92,246,.3); }
        .btn-neon-purple:hover { transform:translateY(-2px); box-shadow:0 0 24px rgba(139,92,246,.5); }
        .btn-neon-red { display:inline-flex; align-items:center; justify-content:center; padding:.625rem 1.25rem; border-radius:.5rem; font-weight:600; font-size:.875rem; background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; border:none; cursor:pointer; transition:all .3s; text-decoration:none; box-shadow:0 0 12px rgba(239,68,68,.3); }
        .btn-neon-red:hover { transform:translateY(-2px); box-shadow:0 0 24px rgba(239,68,68,.5); }

        .btn-icon { display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; border-radius:.5rem; border:none; cursor:pointer; transition:all .3s; color:#fff; font-size:.8rem; }
        .btn-icon:hover { transform:scale(1.15); }
        .btn-icon-cyan  { background:linear-gradient(135deg,#2563eb,#0891b2); box-shadow:0 0 10px rgba(6,182,212,.4); }
        .btn-icon-pink  { background:linear-gradient(135deg,#ec4899,#db2777); box-shadow:0 0 10px rgba(236,72,153,.4); }
        .btn-icon-lime  { background:linear-gradient(135deg,#84cc16,#65a30d); box-shadow:0 0 10px rgba(132,204,22,.4); }
        .btn-icon-yellow{ background:linear-gradient(135deg,#f59e0b,#d97706); box-shadow:0 0 10px rgba(245,158,11,.4); }
        .btn-icon-red   { background:linear-gradient(135deg,#ef4444,#dc2626); box-shadow:0 0 10px rgba(239,68,68,.4); }
        .btn-icon-purple{ background:linear-gradient(135deg,#8b5cf6,#7c3aed); box-shadow:0 0 10px rgba(139,92,246,.4); }

        /* ═══════════════════════════════════════
           TABLE STYLES (LIGHT & DARK MODE)
           ═══════════════════════════════════════ */
        .table-neon { width:100%; border-collapse:collapse; }
        .table-neon thead { background:#f1f5f9; }
        html.dark .table-neon thead { background:#1e293b; }
        .table-neon th { padding:.75rem 1rem; text-align:left; font-size:.7rem; color:#0ea5e9; text-transform:uppercase; letter-spacing:.08em; font-weight:700; border-bottom:2px solid rgba(6,182,212,.25); }
        html.dark .table-neon th { color:#60a5fa; }
        .table-neon td { padding:.75rem 1rem; border-bottom:1px solid #e2e8f0; color:#334155; font-size:.875rem; vertical-align:middle; }
        html.dark .table-neon td { border-bottom:1px solid rgba(51,65,85,.4); color:#cbd5e1; }
        .table-neon tbody tr { transition:all .2s; }
        .table-neon tbody tr:hover { background:rgba(6,182,212,.06); transform:scale(1.005); }
        html.dark .table-neon tbody tr:hover { background:rgba(6,182,212,.06); }

        /* ═══════════════════════════════════════
           ANIMATIONS & SCROLLBAR
           ═══════════════════════════════════════ */
        @keyframes fadeInUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
        @keyframes fadeInLeft { from{opacity:0;transform:translateX(-24px)} to{opacity:1;transform:translateX(0)} }
        @keyframes fadeInRight { from{opacity:0;transform:translateX(24px)} to{opacity:1;transform:translateX(0)} }
        @keyframes scaleIn { from{opacity:0;transform:scale(.9)} to{opacity:1;transform:scale(1)} }
        .animate-fade-in-up    { animation:fadeInUp .5s ease-out both; }
        .animate-fade-in-left  { animation:fadeInLeft .5s ease-out both; }
        .animate-fade-in-right { animation:fadeInRight .5s ease-out both; }
        .animate-scale-in      { animation:scaleIn .4s ease-out both; }
        .anim-delay-1 { animation-delay:.1s; } .anim-delay-2 { animation-delay:.2s; } .anim-delay-3 { animation-delay:.3s; } .anim-delay-4 { animation-delay:.4s; }

        .main-scroll::-webkit-scrollbar { width:8px; }
        .main-scroll::-webkit-scrollbar-track { background:rgba(15,23,42,.1); }
        .dark .main-scroll::-webkit-scrollbar-track { background:rgba(15,23,42,.6); }
        .main-scroll::-webkit-scrollbar-thumb { background:linear-gradient(180deg,#2563eb,#3b82f6); border-radius:4px; }

        .badge { padding:.25rem .75rem; border-radius:9999px; font-size:.75rem; font-weight:600; display:inline-flex; align-items:center; gap:.375rem; }
        .badge-pending  { background:rgba(245,158,11,.15); color:#d97706; border:1px solid rgba(245,158,11,.3); }
        .dark .badge-pending { color:#fbbf24; }
        .badge-proses   { background:rgba(6,182,212,.15);  color:#0891b2; border:1px solid rgba(6,182,212,.3); }
        .dark .badge-proses { color:#60a5fa; }
        .badge-selesai  { background:rgba(132,204,22,.15); color:#65a30d; border:1px solid rgba(132,204,22,.3); }
        .dark .badge-selesai { color:#a3e635; }
        .badge-batal    { background:rgba(239,68,68,.15);  color:#dc2626; border:1px solid rgba(239,68,68,.3); }
        .dark .badge-batal { color:#f87171; }

        select.input-neon { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%2394a3b8'%3E%3Cpath fill-rule='evenodd' d='M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z'/%3E%3C/svg%3E"); background-repeat:no-repeat;background-position:right .5rem center; background-size:1.25rem;-webkit-appearance:none;appearance:none;padding-right:2.5rem; }
        select.input-neon option { background:#ffffff; color:#0f172a; }
        html.dark select.input-neon option { background:#1e293b; color:#f1f5f9; }
    </style>
</head>

<body class="bg-slate-100 text-slate-800 dark:bg-slate-950 dark:text-slate-300 antialiased transition-colors duration-300">
    <!-- Animated Background Engine -->
    <div class="fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute top-[-10%] left-[-10%] w-[40rem] h-[40rem] bg-blue-500/30 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute bottom-[-10%] right-[-10%] w-[40rem] h-[40rem] bg-fuchsia-500/30 rounded-full blur-3xl animate-pulse delay-700"></div>
        <div class="absolute top-1/2 left-1/2 w-[30rem] h-[30rem] -translate-x-1/2 -translate-y-1/2 bg-blue-400/20 rounded-full blur-3xl animate-pulse delay-300"></div>
    </div>

    <!-- ═══ FLEX SHELL ═══ -->
    <div class="flex h-screen overflow-hidden relative z-10">
        {{-- Sidebar --}}
        @include('layouts.navigation')

        {{-- Right Column --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Sticky Top Bar --}}
            <header class="shrink-0 backdrop-blur-xl bg-white/70 dark:bg-slate-900/70 border border-slate-200 dark:border-blue-500/20 shadow-sm dark:shadow-[0_0_20px_rgba(6,182,212,0.15)] rounded-xl mx-4 mt-4 px-8 py-4 z-30 transition-colors duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-purple-500 drop-shadow-[0_0_5px_rgba(6,182,212,0.8)]">
                            @yield('page-title', 'Dashboard')
                        </h1>
                        <p class="text-slate-500 dark:text-slate-400 text-xs mt-0.5">@yield('page-subtitle', 'Welcome back, ' . Auth::user()->name)</p>
                    </div>

                    <div class="flex items-center gap-4">
                        <!-- TOMBOL TOGGLE NIGHT/LIGHT MODE -->
                        <button id="theme-toggle" class="p-2 text-slate-500 dark:text-slate-400 hover:text-blue-500 dark:hover:text-blue-400 transition-colors" title="Ganti Tema">
                            <i class="fas fa-moon dark:hidden"></i>
                            <i class="fas fa-sun hidden dark:block"></i>
                        </button>

                        <button class="relative p-2 text-slate-500 dark:text-slate-400 hover:text-blue-500 dark:hover:text-blue-400 transition-colors">
                            <i class="fas fa-bell text-lg"></i>
                            <span class="absolute top-1 right-1 w-2 h-2 bg-pink-500 rounded-full animate-pulse"></span>
                        </button>

                        <div class="flex items-center gap-3 px-3 py-2 rounded-lg bg-slate-100 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/50 hover:border-blue-500/30 transition-all">
                            <div class="w-8 h-8 bg-gradient-to-br from-blue-400 to-blue-600 rounded-full flex items-center justify-center">
                                <i class="fas fa-user text-white text-xs"></i>
                            </div>
                            <div class="hidden md:block">
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ Auth::user()->name }}</p>
                                <p class="text-[10px] text-slate-500 uppercase tracking-wider">Admin</p>
                            </div>
                            <form method="POST" action="{{ route('logout') }}" class="ml-2 pl-2 border-l border-slate-300 dark:border-slate-700">
                                @csrf
                                <button type="submit" class="text-slate-500 dark:text-slate-400 hover:text-pink-500 transition-colors" title="Logout">
                                    <i class="fas fa-power-off text-sm"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- ═══ SCROLLABLE CONTENT ═══ --}}
            <main class="flex-1 overflow-y-auto main-scroll p-8">
                @if(session('success'))
                <div class="mb-6 p-4 bg-blue-100 dark:bg-blue-900/30 border-l-4 border-blue-500 rounded-r-lg animate-fade-in-left">
                    <div class="flex items-center gap-3">
                        <i class="fas fa-check-circle text-blue-600 dark:text-blue-400"></i>
                        <p class="text-blue-800 dark:text-blue-200 text-sm font-medium">{{ session('success') }}</p>
                    </div>
                </div>
                @endif

                @if(session('error'))
                <div class="mb-6 p-4 bg-pink-100 dark:bg-pink-900/30 border-l-4 border-pink-500 rounded-r-lg animate-fade-in-left">
                    <div class="flex items-center gap-3">
                        <i class="fas fa-times-circle text-pink-600 dark:text-pink-400"></i>
                        <p class="text-pink-800 dark:text-pink-200 text-sm font-medium">{{ session('error') }}</p>
                    </div>
                </div>
                @endif

                <!-- Main content container -->
                <div class="bg-white/70 dark:bg-slate-900/70 backdrop-blur-lg border border-slate-200 dark:border-blue-500/20 shadow-sm dark:shadow-[0_0_20px_rgba(6,182,212,0.15)] rounded-xl p-6 transition-colors duration-300">
                    @yield('content')
                </div>

                <footer class="mt-16 py-6 border-t border-slate-200 dark:border-slate-800/50 text-center transition-colors duration-300">
                    <p class="text-slate-500 dark:text-slate-600 text-xs">&copy; {{ now()->year }} WebKantin &middot; Cyberpunk Admin v2.0</p>
                </footer>
            </main>
        </div>
    </div>

    <!-- SCRIPT UNTUK TOMBOL TOGGLE -->
    <script>
        document.getElementById('theme-toggle').addEventListener('click', function() {
            /*
             * FASE 14 — transisi halus 400 ms (View Transitions bila didukung).
             * Palet warna & layout tidak berubah.
             */
            var isDark = document.documentElement.classList.contains('dark');

            if (window.ekApplyTheme) {
                window.ekApplyTheme(!isDark, true);
                return;
            }

            document.documentElement.classList.toggle('dark', !isDark);
            localStorage.theme = isDark ? 'light' : 'dark';
        });
    </script>
</body>
</html>
from pathlib import Path

admin_path = Path('resources/views/layouts/admin.blade.php')
dash_path = Path('resources/views/dashboard.blade.php')

admin_body = '''<body class="antialiased min-h-screen">

    {{-- Theme Toggle Script (runs before DOM to prevent flash) --}}
    <script>
        (function() {
            const theme = localStorage.getItem('eKantinTheme') || 'day';
            if (theme === 'night') { document.body.classList.add('dark'); }
            else { document.body.classList.remove('dark'); }
        })();
    </script>

    {{-- ═══ BACKGROUND LAYER (z-0, pointer-events-none) --}}
    <div class="fixed inset-0 z-0 pointer-events-none overflow-hidden">
        <div class="sky-cloud top-[5%] left-[10%] animate-float-cloud">☁️</div>
        <div class="sky-cloud top-[15%] right-[20%] animate-float-cloud-slow" style="animation-delay:2s;font-size:5rem;">☁️</div>
        <div class="sky-cloud bottom-[20%] left-[5%] animate-float-cloud" style="animation-delay:4s;font-size:6rem;">☁️</div>
        <div class="sky-cloud top-[40%] right-[10%] animate-float-cloud-slow" style="animation-delay:3s;font-size:4.5rem;">☁️</div>

        <div class="night-star top-[8%] left-[15%] animate-twinkle" style="font-size:1.8rem;">✨</div>
        <div class="night-star top-[20%] right-[25%] animate-twinkle" style="animation-delay:1s;font-size:2.2rem;">⭐</div>
        <div class="night-star top-[50%] left-[8%] animate-twinkle" style="animation-delay:2s;font-size:1.5rem;">✨</div>
        <div class="night-star bottom-[30%] right-[15%] animate-twinkle" style="animation-delay:.5s;font-size:2rem;">⭐</div>
        <div class="night-star top-[70%] left-[40%] animate-twinkle" style="animation-delay:3s;font-size:1.3rem;">✨</div>
    </div>

    {{-- ═══ TOAST NOTIFICATION (z-9999) --}}
    <div id="order-toast" class="toast-notification glass-card">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-amber-400 to-rose-500 flex items-center justify-center shrink-0">
                <i class="fas fa-bell text-white"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p id="toast-title" class="text-sm font-bold text-slate-800 dark:text-white">New Order!</p>
                <p id="toast-message" class="text-xs text-slate-500 dark:text-slate-400 truncate">A customer just placed an order</p>
            </div>
            <button onclick="closeToast()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 shrink-0">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    {{-- ═══ MAIN SHELL (z-10, above background) --}}
    <div class="relative z-10 flex h-screen overflow-hidden">

        @include('layouts.sidebar')

        <div class="flex-1 flex flex-col min-w-0 lg:ml-64">
            <header class="shrink-0 glass-card rounded-none lg:rounded-b-2xl mx-0 lg:mx-4 lg:mt-4 px-6 py-3 z-30">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-lg lg:text-xl font-bold text-sky-700 dark:text-transparent dark:bg-clip-text dark:bg-gradient-to-r dark:from-cyan-400 dark:to-purple-500">
                            @yield('page-title', 'Dashboard')
                        </h1>
                        <p class="text-slate-500 dark:text-slate-400 text-xs mt-0.5">@yield('page-subtitle', 'Welcome back, ' . Auth::user()->name)</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/50 dark:bg-slate-800/40 border border-sky-200 dark:border-slate-700/50">
                            <i class="fas fa-sun text-amber-400 text-sm"></i>
                            <input type="checkbox" id="theme-toggle" class="hidden">
                            <label for="theme-toggle" class="toggle-label"></label>
                            <i class="fas fa-moon text-slate-400 dark:text-cyan-300 text-sm"></i>
                        </div>
                        <button id="bell-btn" class="relative p-2.5 rounded-lg bg-white/50 dark:bg-slate-800/40 border border-sky-200 dark:border-slate-700/50 text-slate-500 dark:text-slate-400 hover:text-sky-500 dark:hover:text-cyan-300 transition-all">
                            <i class="fas fa-bell text-lg"></i>
                            <span id="bell-dot" class="absolute top-1.5 right-1.5 w-2.5 h-2.5 bg-rose-500 rounded-full animate-pulse hidden"></span>
                        </button>
                        <div class="flex items-center gap-3 px-3 py-1.5 rounded-lg bg-white/50 dark:bg-slate-800/40 border border-sky-200 dark:border-slate-700/50">
                            <div class="w-8 h-8 bg-gradient-to-br from-sky-400 to-blue-500 dark:from-cyan-400 dark:to-blue-600 rounded-full flex items-center justify-center">
                                <i class="fas fa-user text-white text-xs"></i>
                            </div>
                            <div class="hidden md:block">
                                <p class="text-xs font-bold text-sky-800 dark:text-slate-200">{{ Auth::user()->name }}</p>
                                <p class="text-[10px] text-sky-500 dark:text-slate-500 uppercase tracking-wider">Admin</p>
                            </div>
                            <form method="POST" action="{{ route('logout') }}" class="ml-1 pl-2 border-l border-sky-200 dark:border-slate-700">
                                @csrf
                                <button type="submit" class="text-slate-400 dark:text-slate-500 hover:text-rose-500 dark:hover:text-rose-400 transition-colors" title="Logout">
                                    <i class="fas fa-power-off text-sm"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto">
                @yield('content')
            </main>

            <footer class="pt-4 pb-4 border-t border-sky-200 dark:border-cyan-500/20 text-center">
                <div class="flex flex-col items-center gap-2">
                    <div class="flex items-center gap-2 text-xs text-slate-400 dark:text-slate-500">
                        <i class="fas fa-copyright"></i>
                        <span>{{ now()->year }} E-Kantin. All rights reserved.</span>
                    </div>
                    <p class="text-sm font-semibold text-transparent bg-clip-text bg-gradient-to-r from-sky-500 via-rose-400 to-violet-500 dark:from-cyan-400 dark:via-pink-400 dark:to-purple-400">
                        <i class="fas fa-code mr-1.5"></i>
                        System Developed by <span class="font-bold text-sky-600 dark:text-cyan-300">Gumilang Tirtha Perdana</span>
                        <i class="fas fa-heart text-rose-400 ml-1.5 animate-pulse"></i>
                    </p>
                    <div class="flex items-center gap-4 mt-1 text-[10px] text-slate-400 dark:text-slate-600">
                        <span><i class="fab fa-laravel mr-1"></i>Laravel</span>
                        <span><i class="fab fa-android mr-1"></i>Android</span>
                        <span><i class="fas fa-database mr-1"></i>MySQL</span>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const toggle = document.getElementById('theme-toggle');
        const currentTheme = localStorage.getItem('eKantinTheme') || 'day';

        if (currentTheme === 'night') {
            if (toggle) toggle.checked = true;
            document.body.classList.add('dark');
        }

        if (toggle) {
            toggle.addEventListener('change', function() {
                if (this.checked) {
                    document.body.classList.add('dark');
                    localStorage.setItem('eKantinTheme', 'night');
                } else {
                    document.body.classList.remove('dark');
                    localStorage.setItem('eKantinTheme', 'day');
                }
            });
        }

        let lastOrderId = 0;
        const bellDot = document.getElementById('bell-dot');
        const toast = document.getElementById('order-toast');
        const toastTitle = document.getElementById('toast-title');
        const toastMsg = document.getElementById('toast-message');

        async function checkNewOrders() {
            try {
                const res = await fetch('/api/check-new-orders');
                if (!res.ok) return;
                const data = await res.json();
                if (data.last_id && data.last_id > lastOrderId) {
                    lastOrderId = data.last_id;
                    if (bellDot) bellDot.classList.remove('hidden');
                    if (toast) {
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
    });
    </script>

</body>
</html>
'''

current = admin_path.read_text(encoding='utf-8')
start = current.find('<body class="antialiased min-h-screen">')
end = current.rfind('</html>')
if start == -1 or end == -1:
    raise RuntimeError('Could not locate body markers in admin layout')

new_content = current[:start] + admin_body + current[end + len('</html>'):]
admin_path.write_text(new_content, encoding='utf-8')

dash_path.write_text('''@extends('layouts.admin')

@section('content')
<div class="p-6 relative z-50">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-cyan-500/30 rounded-xl p-8 shadow-2xl">
        <h1 class="text-4xl font-bold text-slate-800 dark:text-white mb-4">
            TEST DASHBOARD ACCESSIBLE
        </h1>
        <p class="text-slate-600 dark:text-slate-300">
            If you can see this box, the layout system is officially fixed!
        </p>
        <!-- Place the actual stat cards, charts, and activity logs below this -->
    </div>
</div>
@endsection
''', encoding='utf-8')

print('Rewritten dashboard and updated admin layout body successfully.')

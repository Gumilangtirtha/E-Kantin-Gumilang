{{-- ═══ SIDEBAR ═══ --}}
<aside class="w-64 shrink-0 h-full bg-white dark:bg-slate-900/95 border-r border-slate-200 dark:border-blue-500/15 backdrop-blur-xl flex flex-col z-40 transition-colors duration-300">

    {{-- Logo --}}
    <div class="p-6 border-b border-slate-200 dark:border-slate-800/60 transition-colors duration-300">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
            <div class="w-10 h-10 bg-gradient-to-br from-blue-400 to-blue-600 rounded-lg flex items-center justify-center shadow-lg shadow-blue-500/20 group-hover:shadow-blue-500/40 transition-all group-hover:scale-110">
                <i class="fas fa-utensils text-white text-sm"></i>
            </div>
            <div>
                <h1 class="logo-font text-lg font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-blue-500">WebKantin</h1>
                <p class="text-[10px] text-slate-400 dark:text-slate-500 uppercase tracking-widest transition-colors duration-300">Cyberpunk Admin</p>
            </div>
        </a>
    </div>

    {{-- Navigation Links --}}
    <nav class="flex-1 py-4 px-3 space-y-1 overflow-y-auto main-scroll">
        @php
            $links = [
                ['route'=>'dashboard',       'icon'=>'fas fa-tachometer-alt', 'label'=>'Dashboard',     'color'=>'cyan'],
                ['route'=>'kantins.index',   'icon'=>'fas fa-store',         'label'=>'Kantins',        'color'=>'pink'],
                ['route'=>'menus.index',     'icon'=>'fas fa-hamburger',     'label'=>'Menus',          'color'=>'purple'],
                ['route'=>'transaksis.index','icon'=>'fas fa-receipt',       'label'=>'Transactions',   'color'=>'yellow'],
                ['route'=>'admin.refunds.index','icon'=>'fas fa-rotate-left','label'=>'Refunds',        'color'=>'pink'],
                ['route'=>'profile.edit',    'icon'=>'fas fa-cog',           'label'=>'Settings',       'color'=>'lime'],
            ];
        @endphp

        @foreach($links as $link)
            @php
                $active = request()->routeIs($link['route']) || request()->routeIs(str_replace('.index','.', $link['route']).'*');
                $colorMap = [
                    'cyan'  =>['border'=>'border-blue-500',  'bg'=>'bg-blue-50 dark:bg-blue-500/10', 'text'=>'text-blue-600 dark:text-blue-400',  'icon'=>'text-blue-600 dark:text-blue-400'],
                    'pink'  =>['border'=>'border-pink-500',  'bg'=>'bg-pink-50 dark:bg-pink-500/10', 'text'=>'text-pink-600 dark:text-pink-400',  'icon'=>'text-pink-600 dark:text-pink-400'],
                    'purple'=>['border'=>'border-purple-500','bg'=>'bg-purple-50 dark:bg-purple-500/10','text'=>'text-purple-600 dark:text-purple-400','icon'=>'text-purple-600 dark:text-purple-400'],
                    'yellow'=>['border'=>'border-yellow-500','bg'=>'bg-yellow-50 dark:bg-yellow-500/10','text'=>'text-yellow-600 dark:text-yellow-400','icon'=>'text-yellow-600 dark:text-yellow-400'],
                    'lime'  =>['border'=>'border-blue-500',  'bg'=>'bg-blue-50 dark:bg-blue-500/10', 'text'=>'text-blue-600 dark:text-blue-400',  'icon'=>'text-blue-600 dark:text-blue-400'],
                ];
                $c = $colorMap[$link['color']];
            @endphp
            <a href="{{ route($link['route']) }}"
               class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 group
                      {{ $active
                          ? $c['bg'].' border-l-4 '.$c['border'].' '.$c['text']
                          : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-white border-l-4 border-transparent' }}">
                <i class="{{ $link['icon'] }} w-5 text-center transition-colors {{ $active ? $c['icon'] : 'text-slate-400 dark:text-slate-500 group-hover:text-slate-600 dark:group-hover:text-slate-300' }}"></i>
                <span class="text-sm font-medium">{{ $link['label'] }}</span>
                @if($active)
                    <i class="fas fa-chevron-right ml-auto text-xs opacity-50"></i>
                @endif
            </a>
        @endforeach
    </nav>

    {{-- User Info at Bottom --}}
    <div class="p-4 border-t border-slate-200 dark:border-slate-800/60 transition-colors duration-300">
        <div class="flex items-center gap-3 px-3 py-2.5 rounded-lg bg-slate-100 dark:bg-slate-800/40 transition-colors duration-300">
            {{-- AVATAR: Tampilkan foto jika ada, ikon default jika tidak --}}
            @if(Auth::user()->avatar && Storage::disk('public')->exists(Auth::user()->avatar))
                <img src="{{ asset('storage/' . Auth::user()->avatar) }}"
                     alt="{{ Auth::user()->name }}"
                     class="w-9 h-9 rounded-full object-cover shrink-0">
            @else
                <div class="w-9 h-9 bg-gradient-to-br from-blue-400 to-blue-600 rounded-full flex items-center justify-center shrink-0">
                    <i class="fas fa-user text-white text-xs"></i>
                </div>
            @endif

            <div class="min-w-0 flex-1">
                <p class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate transition-colors duration-300">{{ Auth::user()->name }}</p>
                <p class="text-[10px] text-slate-500 uppercase tracking-wider">Admin</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-slate-400 dark:text-slate-500 hover:text-pink-500 transition-colors p-1" title="Logout">
                    <i class="fas fa-sign-out-alt text-sm"></i>
                </button>
            </form>
        </div>
    </div>
</aside>
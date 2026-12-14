<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'WebKantin') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=orbitron:400,700,900|inter:400,500,600,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Inter', sans-serif; }
        .logo-font { font-family: 'Orbitron', sans-serif; }

        @keyframes blob1 {
            0%,100%{transform:translate(0,0) scale(1)}
            33%{transform:translate(120px,-60px) scale(1.1)}
            66%{transform:translate(-40px,80px) scale(.95)}
        }
        @keyframes blob2 {
            0%,100%{transform:translate(0,0) scale(1)}
            50%{transform:translate(-100px,60px) scale(1.15)}
        }
        @keyframes blob3 {
            0%,100%{transform:translate(0,0) scale(1)}
            50%{transform:translate(80px,-80px) scale(1.1)}
        }
        @keyframes float-icon {
            0%,100%{transform:translateY(0)}
            50%{transform:translateY(-8px)}
        }
        @keyframes fadeInUp {
            from{opacity:0;transform:translateY(30px)}
            to{opacity:1;transform:translateY(0)}
        }
        @keyframes glow {
            0%,100%{text-shadow:0 0 10px rgba(6,182,212,.6),0 0 20px rgba(6,182,212,.4)}
            50%{text-shadow:0 0 20px rgba(6,182,212,.8),0 0 40px rgba(6,182,212,.5)}
        }

        .bg-blob {
            position:fixed;border-radius:50%;filter:blur(120px);
            opacity:.2;pointer-events:none;z-index:0;
        }
        .bg-blob-1 {
            width:600px;height:600px;top:-150px;left:-150px;
            background:linear-gradient(135deg,#2563eb,#3b82f6);
            animation:blob1 25s ease-in-out infinite;
        }
        .bg-blob-2 {
            width:500px;height:500px;bottom:-100px;right:-100px;
            background:linear-gradient(135deg,#ec4899,#8b5cf6);
            animation:blob2 22s ease-in-out infinite;
        }
        .bg-blob-3 {
            width:400px;height:400px;top:40%;left:40%;
            background:linear-gradient(135deg,#3b82f6,#2563eb);
            animation:blob3 20s ease-in-out infinite;
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-300 antialiased min-h-screen flex flex-col items-center justify-center overflow-hidden relative">
    <!-- Blobs -->
    <div class="bg-blob bg-blob-1"></div>
    <div class="bg-blob bg-blob-2"></div>
    <div class="bg-blob bg-blob-3"></div>

    <div class="relative z-10 w-full max-w-4xl mx-auto px-6 py-12" style="animation:fadeInUp .6s ease-out both">

        <!-- Hero -->
        <div class="text-center mb-12">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl mb-6 shadow-lg shadow-blue-500/30" style="animation:float-icon 3s ease-in-out infinite">
                <i class="fas fa-utensils text-3xl text-white"></i>
            </div>
            <h1 class="logo-font text-5xl md:text-6xl font-black text-transparent bg-clip-text bg-gradient-to-r from-blue-400 via-blue-500 to-purple-500 mb-3" style="animation:glow 3s ease-in-out infinite">
                WebKantin
            </h1>
            <p class="text-lg text-slate-400 max-w-md mx-auto">
                Cyberpunk Admin Panel for E-Kantin Management System
            </p>
        </div>

        <!-- Feature Cards -->
        <div class="grid md:grid-cols-3 gap-6 mb-12">
            <div class="bg-slate-900/60 backdrop-blur-md border border-blue-500/20 rounded-xl p-6 hover:border-blue-500/40 transition-all hover:-translate-y-1 group" style="animation:fadeInUp .5s ease-out .1s both">
                <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-700 rounded-lg flex items-center justify-center mb-4 group-hover:shadow-lg group-hover:shadow-blue-500/30 transition-all">
                    <i class="fas fa-store text-xl text-white"></i>
                </div>
                <h3 class="text-lg font-bold text-white mb-2">Kantin Manager</h3>
                <p class="text-slate-400 text-sm">Manage multiple canteen stores with ratings and descriptions.</p>
            </div>

            <div class="bg-slate-900/60 backdrop-blur-md border border-pink-500/20 rounded-xl p-6 hover:border-pink-500/40 transition-all hover:-translate-y-1 group" style="animation:fadeInUp .5s ease-out .2s both">
                <div class="w-12 h-12 bg-gradient-to-br from-pink-500 to-purple-600 rounded-lg flex items-center justify-center mb-4 group-hover:shadow-lg group-hover:shadow-pink-500/30 transition-all">
                    <i class="fas fa-hamburger text-xl text-white"></i>
                </div>
                <h3 class="text-lg font-bold text-white mb-2">Menu System</h3>
                <p class="text-slate-400 text-sm">Create and manage food menus with images and pricing.</p>
            </div>

            <div class="bg-slate-900/60 backdrop-blur-md border border-blue-500/20 rounded-xl p-6 hover:border-blue-500/40 transition-all hover:-translate-y-1 group" style="animation:fadeInUp .5s ease-out .3s both">
                <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg flex items-center justify-center mb-4 group-hover:shadow-lg group-hover:shadow-blue-500/30 transition-all">
                    <i class="fas fa-receipt text-xl text-white"></i>
                </div>
                <h3 class="text-lg font-bold text-white mb-2">Transactions</h3>
                <p class="text-slate-400 text-sm">Real-time order tracking from Android mobile app.</p>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row items-center justify-center gap-4" style="animation:fadeInUp .5s ease-out .4s both">
            @if (Route::has('login'))
                @auth
                    <a href="{{ url('/dashboard') }}" class="w-full sm:w-auto px-8 py-3.5 bg-gradient-to-r from-blue-600 to-blue-600 text-white font-bold rounded-xl hover:from-blue-500 hover:to-blue-500 hover:shadow-lg hover:shadow-blue-500/40 transition-all transform hover:-translate-y-0.5 text-center">
                        <i class="fas fa-tachometer-alt mr-2"></i>Go to Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="w-full sm:w-auto px-8 py-3.5 bg-gradient-to-r from-blue-600 to-blue-600 text-white font-bold rounded-xl hover:from-blue-500 hover:to-blue-500 hover:shadow-lg hover:shadow-blue-500/40 transition-all transform hover:-translate-y-0.5 text-center">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login
                    </a>

                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="w-full sm:w-auto px-8 py-3.5 bg-slate-800 border border-slate-600 text-slate-300 font-bold rounded-xl hover:border-blue-500/40 hover:text-white transition-all transform hover:-translate-y-0.5 text-center">
                            <i class="fas fa-user-plus mr-2"></i>Register
                        </a>
                    @endif
                @endauth
            @endif
        </div>

        <!-- Footer -->
        <div class="text-center mt-16">
            <p class="text-slate-400 text-xs">&copy; {{ now()->year }} WebKantin &middot; Powered by Neon Technology &middot; Laravel v{{ Illuminate\Foundation\Application::VERSION }}</p>
        </div>
    </div>
</body>
</html>

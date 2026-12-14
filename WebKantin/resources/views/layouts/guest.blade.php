<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'WebKantin') }} - Neon Food District</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=orbitron:400,700,900|poppins:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

    <style>
        body { 
            font-family: 'Poppins', sans-serif;
            background-color: #020617; /* slate-950 */
        }
        .logo-font { font-family: 'Orbitron', sans-serif; }
        
        /* Cyberpunk Grid */
        .cyber-grid {
            background-image: 
                linear-gradient(rgba(236, 72, 153, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(6, 182, 212, 0.05) 1px, transparent 1px);
            background-size: 40px 40px;
            background-position: center center;
        }

        /* Ambient Breathing Lights */
        @keyframes breathe {
            0%, 100% { transform: scale(1); opacity: 0.3; }
            50% { transform: scale(1.1); opacity: 0.5; }
        }
        .ambient-glow {
            position: absolute;
            border-radius: 50%;
            filter: blur(100px);
            animation: breathe 8s infinite ease-in-out;
        }

        /* Floating Neon Food Engine */
        @keyframes floatUp {
            0% { transform: translateY(110vh) rotate(0deg) scale(0.8); opacity: 0; }
            10% { opacity: 0.4; }
            90% { opacity: 0.4; }
            100% { transform: translateY(-20vh) rotate(360deg) scale(1.2); opacity: 0; }
        }
        .neon-food {
            position: absolute;
            color: transparent;
            -webkit-text-stroke: 1.5px;
            animation: floatUp linear infinite;
        }
        /* Food Glow Colors */
        .glow-pink { -webkit-text-stroke-color: #ec4899; filter: drop-shadow(0 0 10px rgba(236,72,153,0.8)); }
        .glow-cyan { -webkit-text-stroke-color: #2563eb; filter: drop-shadow(0 0 10px rgba(6,182,212,0.8)); }
        .glow-yellow { -webkit-text-stroke-color: #eab308; filter: drop-shadow(0 0 10px rgba(234,179,8,0.8)); }

        /* Icon Variants */
        .f-1 { left: 15%; font-size: 4rem; animation-duration: 22s; animation-delay: 0s; }
        .f-2 { left: 35%; font-size: 2.5rem; animation-duration: 18s; animation-delay: 5s; }
        .f-3 { left: 55%; font-size: 5rem; animation-duration: 25s; animation-delay: 2s; }
        .f-4 { left: 75%; font-size: 3rem; animation-duration: 20s; animation-delay: 8s; }
        .f-5 { left: 85%; font-size: 4.5rem; animation-duration: 24s; animation-delay: 12s; }
    </style>
</head>
<body class="text-slate-200 antialiased cyber-grid">
    
    <div class="fixed inset-0 z-0 overflow-hidden pointer-events-none">
        <div class="ambient-glow bg-pink-600 w-[35rem] h-[35rem] top-[-10%] left-[-10%]"></div>
        <div class="ambient-glow bg-blue-600 w-[35rem] h-[35rem] bottom-[-10%] right-[-10%]" style="animation-delay: -4s;"></div>

        <i class="fas fa-burger neon-food glow-pink f-1"></i>
        <i class="fas fa-pizza-slice neon-food glow-yellow f-2"></i>
        <i class="fas fa-bowl-food neon-food glow-cyan f-3"></i>
        <i class="fas fa-hotdog neon-food glow-pink f-4"></i>
        <i class="fas fa-mug-hot neon-food glow-yellow f-5"></i>
    </div>

    <div class="relative z-10 min-h-screen flex flex-col justify-center items-center py-12 px-4 sm:px-6">
        
        <div class="w-full sm:max-w-md">
            <div class="text-center mb-8">
                <h1 class="logo-font text-5xl font-black text-transparent bg-clip-text bg-gradient-to-r from-pink-500 via-purple-500 to-blue-500 drop-shadow-[0_0_15px_rgba(236,72,153,0.6)] mb-2 tracking-widest">
                    <i class="fas fa-utensils text-pink-500 mr-2 drop-shadow-[0_0_10px_rgba(236,72,153,1)]"></i>KANTIN
                </h1>
                <p class="text-blue-400 font-bold tracking-[0.3em] uppercase text-xs drop-shadow-[0_0_5px_rgba(6,182,212,0.8)]">
                    Neon Food District
                </p>
            </div>

            <div class="bg-slate-900/70 backdrop-blur-xl border-y border-t-pink-500/50 border-b-blue-500/50 rounded-2xl px-8 py-10 shadow-[0_0_40px_rgba(0,0,0,0.8)] relative">
                <div class="absolute top-0 left-0 w-full h-[2px] bg-gradient-to-r from-pink-500 to-blue-500 opacity-60"></div>
                
                {{ $slot }}
            </div>

            <div class="text-center mt-8 pb-6">
                <p class="text-slate-500 text-xs font-medium tracking-wide">
                    &copy; {{ now()->year }} WebKantin System. <br> Powered by Neon Technology.
                </p>
            </div>
        </div>

    </div>
</body>
</html>
<x-guest-layout>
    <div class="mb-8 text-center">
        <h2 class="text-3xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-blue-500 mb-2 drop-shadow-[0_0_10px_rgba(6,182,212,0.5)]">
            New Citizen
        </h2>
        <p class="text-slate-400 text-sm">Register to join the WebKantin network</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <div>
            <label for="name" class="block text-sm font-semibold text-blue-400 mb-2 tracking-wide">
                <i class="fas fa-user-astronaut mr-2"></i>FULL NAME
            </label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                   class="w-full px-4 py-3.5 bg-slate-800/80 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/40 transition-all shadow-sm" 
                   placeholder="Enter your name">
            @error('name')
                <p class="text-red-400 text-xs mt-2 font-medium"><i class="fas fa-exclamation-triangle mr-1"></i>{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-blue-400 mb-2 tracking-wide">
                <i class="fas fa-envelope mr-2"></i>EMAIL ADDRESS
            </label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                   class="w-full px-4 py-3.5 bg-slate-800/80 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/40 transition-all shadow-sm" 
                   placeholder="citizen@kantin.neon">
            @error('email')
                <p class="text-red-400 text-xs mt-2 font-medium"><i class="fas fa-exclamation-triangle mr-1"></i>{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-pink-400 mb-2 tracking-wide">
                <i class="fas fa-key mr-2"></i>PASSWORD
            </label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                   class="w-full px-4 py-3.5 bg-slate-800/80 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:border-pink-500 focus:ring-2 focus:ring-pink-500/40 transition-all shadow-sm" 
                   placeholder="••••••••">
            @error('password')
                <p class="text-red-400 text-xs mt-2 font-medium"><i class="fas fa-exclamation-triangle mr-1"></i>{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-pink-400 mb-2 tracking-wide">
                <i class="fas fa-shield-alt mr-2"></i>CONFIRM PASSWORD
            </label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                   class="w-full px-4 py-3.5 bg-slate-800/80 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:border-pink-500 focus:ring-2 focus:ring-pink-500/40 transition-all shadow-sm" 
                   placeholder="••••••••">
            @error('password_confirmation')
                <p class="text-red-400 text-xs mt-2 font-medium"><i class="fas fa-exclamation-triangle mr-1"></i>{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="w-full mt-6 px-6 py-4 bg-gradient-to-r from-blue-600 to-blue-600 text-white font-bold tracking-wider rounded-xl hover:from-blue-500 hover:to-blue-500 hover:shadow-[0_0_20px_rgba(6,182,212,0.5)] focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:ring-offset-slate-900 transition-all transform hover:-translate-y-1">
            <i class="fas fa-satellite-dish mr-2"></i> INITIALIZE ACCOUNT
        </button>
    </form>

    <div class="mt-8 text-center border-t border-slate-800 pt-6">
        <p class="text-slate-400 text-sm">
            Already registered? 
            <a href="{{ route('login') }}" class="text-blue-400 hover:text-blue-300 font-bold hover:underline underline-offset-4 transition-all drop-shadow-[0_0_5px_rgba(6,182,212,0.5)]">
                Login here
            </a>
        </p>
    </div>
</x-guest-layout>

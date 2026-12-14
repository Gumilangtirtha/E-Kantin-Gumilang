<x-guest-layout>
    <!-- Header -->
    <div class="mb-8 text-center">
        <h2 class="text-3xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-yellow-400 to-orange-500 mb-2" style="text-shadow: 0 0 15px rgba(245,158,11,0.4);">
            <i class="fas fa-shield-alt mr-2"></i>Confirm Password
        </h2>
        <p class="text-slate-400 text-sm">This is a secure area. Please confirm your password before continuing.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-6">
        @csrf

        <div>
            <label for="password" class="block text-sm font-semibold text-blue-400 mb-2">
                <i class="fas fa-lock mr-2"></i>Password
            </label>
            <input id="password"
                   type="password"
                   name="password"
                   required
                   autocomplete="current-password"
                   class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/50 transition-all"
                   placeholder="Enter your password">
            @error('password')
                <p class="text-pink-400 text-sm mt-2"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="w-full px-6 py-3.5 bg-gradient-to-r from-yellow-500 to-orange-600 text-white font-bold rounded-lg hover:from-yellow-400 hover:to-orange-500 hover:shadow-lg hover:shadow-yellow-500/50 focus:outline-none focus:ring-2 focus:ring-yellow-400 transition-all transform hover:scale-[1.02]">
            <i class="fas fa-check-circle mr-2"></i>Confirm
        </button>
    </form>
</x-guest-layout>

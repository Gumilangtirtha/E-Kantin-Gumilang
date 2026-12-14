<x-guest-layout>
    <!-- Header -->
    <div class="mb-8 text-center">
        <h2 class="text-3xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-pink-400 to-purple-500 mb-2" style="text-shadow: 0 0 15px rgba(236,72,153,0.4);">
            <i class="fas fa-key mr-2"></i>Forgot Password
        </h2>
        <p class="text-slate-400 text-sm">No worries! Enter your email and we'll send you a reset link.</p>
    </div>

    <!-- Session Status -->
    @if (session('status'))
        <div class="mb-4 p-3 bg-blue-500/20 border border-blue-400/30 rounded-lg">
            <p class="text-blue-300 text-sm"><i class="fas fa-check-circle mr-2"></i>{{ session('status') }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-6">
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-sm font-semibold text-blue-400 mb-2">
                <i class="fas fa-envelope mr-2"></i>Email Address
            </label>
            <input id="email"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   required
                   autofocus
                   class="w-full px-4 py-3 bg-slate-800 border border-slate-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/50 transition-all"
                   placeholder="Enter your email address">
            @error('email')
                <p class="text-pink-400 text-sm mt-2"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
            @enderror
        </div>

        <!-- Submit Button -->
        <button type="submit" class="w-full px-6 py-3.5 bg-gradient-to-r from-pink-600 to-purple-600 text-white font-bold rounded-lg hover:from-pink-500 hover:to-purple-500 hover:shadow-lg hover:shadow-pink-500/50 focus:outline-none focus:ring-2 focus:ring-pink-400 transition-all transform hover:scale-[1.02]">
            <i class="fas fa-paper-plane mr-2"></i>Send Reset Link
        </button>
    </form>

    <!-- Back to Login -->
    <div class="mt-6 text-center border-t border-slate-700 pt-6">
        <p class="text-slate-400 text-sm">
            Remember your password?
            <a href="{{ route('login') }}" class="text-blue-400 hover:text-blue-300 font-semibold transition-colors">
                Back to Login
            </a>
        </p>
    </div>
</x-guest-layout>

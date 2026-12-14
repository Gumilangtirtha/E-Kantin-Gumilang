<x-guest-layout>
    <!-- Welcome Header -->
    <div class="mb-8 text-center">
        <h2 class="text-3xl font-bold text-blue-400 mb-2" style="text-shadow: 0 0 15px rgba(6, 182, 212, 0.6);">
            Welcome Back
        </h2>
        <p class="text-slate-400 text-sm">Enter your credentials to access the dashboard</p>
    </div>

    <!-- Session Status -->
    @if (session('status'))
        <div class="mb-4 p-3 bg-blue-500/20 border border-blue-400 rounded-lg">
            <p class="text-blue-300 text-sm">{{ session('status') }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-6">
        @csrf

        <!-- Email -->
        <div>
            <label for="email" class="block text-sm font-medium text-blue-400 mb-2">
                <i class="fas fa-envelope mr-2"></i>Email Address
            </label>
                 <input id="email" 
                     type="email" 
                     name="email" 
                     value="{{ old('email') }}" 
                     required 
                     autofocus 
                     autocomplete="username"
class="w-full px-4 py-3.5 bg-slate-800/80 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/40 transition-all shadow-sm" 
                     placeholder="Enter your email">
            @error('email')
                <p class="text-pink-500 text-sm mt-2"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
            @enderror
        </div>

        <!-- Password -->
        <div>
            <label for="password" class="block text-sm font-medium text-blue-400 mb-2">
                <i class="fas fa-lock mr-2"></i>Password
            </label>
            <div class="relative">
                <input id="password" 
                       type="password" 
                       name="password" 
                       required 
                       autocomplete="current-password"
class="w-full pr-12 px-4 py-3.5 bg-slate-800/80 border border-slate-600 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/40 transition-all shadow-sm"
                       placeholder="Enter your password">
                <button type="button" id="togglePassword" aria-label="Toggle password visibility" class="absolute inset-y-0 right-3 flex items-center text-slate-300 hover:text-slate-100">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
            @error('password')
                <p class="text-pink-500 text-sm mt-2"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
            @enderror
        </div>

        <!-- Remember Me & Forgot Password -->
        <div class="flex items-center justify-between">
            <label class="flex items-center cursor-pointer">
                <input type="checkbox" 
                       name="remember" 
                       class="w-4 h-4 bg-slate-700 border-slate-500 rounded text-blue-500 focus:ring-blue-500 focus:ring-2">
                <span class="ml-2 text-sm text-slate-300">Remember me</span>
            </label>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-sm text-blue-400 hover:text-blue-300 transition-colors">
                    Forgot password?
                </a>
            @endif
        </div>

        <!-- Submit Button -->
        <button type="submit" class="w-full px-6 py-3.5 bg-gradient-to-r from-blue-600 to-blue-600 text-white font-bold rounded-lg hover:from-blue-500 hover:to-blue-500 hover:shadow-lg hover:shadow-blue-500/50 focus:outline-none focus:ring-2 focus:ring-blue-400 transition-all transform hover:scale-[1.02]">
            <i class="fas fa-sign-in-alt mr-2"></i>Login to Dashboard
        </button>
    </form>

    <!-- Register Link -->
    <div class="mt-6 text-center border-t border-slate-700 pt-6">
        <p class="text-slate-400 text-sm">
            Don't have an account? 
            <a href="{{ route('register') }}" class="text-blue-400 hover:text-blue-300 font-semibold transition-colors">
                Register here
            </a>
        </p>
    </div>
</x-guest-layout>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const pwd = document.getElementById('password');
        const toggle = document.getElementById('togglePassword');
        if (!pwd || !toggle) return;
        toggle.addEventListener('click', function () {
            const isPassword = pwd.type === 'password';
            pwd.type = isPassword ? 'text' : 'password';
            toggle.innerHTML = isPassword ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
        });
    });
    </script>

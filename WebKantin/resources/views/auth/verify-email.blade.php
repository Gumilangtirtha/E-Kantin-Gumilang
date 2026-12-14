<x-guest-layout>
    <!-- Header -->
    <div class="mb-8 text-center">
        <h2 class="text-3xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-purple-400 to-pink-500 mb-2" style="text-shadow: 0 0 15px rgba(139,92,246,0.4);">
            <i class="fas fa-envelope-open mr-2"></i>Verify Email
        </h2>
        <p class="text-slate-400 text-sm">Thanks for signing up! Please verify your email address by clicking the link we sent you.</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 p-3 bg-blue-500/20 border border-blue-400/30 rounded-lg">
            <p class="text-blue-300 text-sm"><i class="fas fa-check-circle mr-2"></i>A new verification link has been sent to your email address.</p>
        </div>
    @endif

    <div class="flex flex-col gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="w-full px-6 py-3.5 bg-gradient-to-r from-purple-600 to-pink-600 text-white font-bold rounded-lg hover:from-purple-500 hover:to-pink-500 hover:shadow-lg hover:shadow-purple-500/50 focus:outline-none focus:ring-2 focus:ring-purple-400 transition-all transform hover:scale-[1.02]">
                <i class="fas fa-paper-plane mr-2"></i>Resend Verification Email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full px-6 py-3 text-slate-400 hover:text-white text-sm font-medium transition-colors text-center">
                <i class="fas fa-sign-out-alt mr-2"></i>Log Out
            </button>
        </form>
    </div>
</x-guest-layout>

<section class="bg-slate-900/80 backdrop-blur-md shadow-2xl sm:rounded-xl border border-blue-500/30 p-4 sm:p-8">
    <header>
        <h2 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <i class="fas fa-exclamation-triangle text-blue-400"></i>
            {{ __('Delete Account') }}
        </h2>

        <p class="mt-2 text-sm text-slate-400">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="mt-4 bg-red-600 hover:bg-red-500 text-white font-bold rounded-md transition duration-150 px-4 py-2"
    >{{ __('Delete Account') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 bg-slate-900/95 rounded-2xl border border-slate-700">
            @csrf
            @method('delete')

            <h2 class="text-xl font-bold text-slate-900 dark:text-white">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-2 text-sm text-slate-400">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="{{ __('Password') }}" class="text-sm font-semibold text-blue-400" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-full rounded-lg border border-slate-600 bg-slate-800 text-white placeholder-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/50"
                    placeholder="{{ __('Password') }}"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2 text-pink-400 text-sm" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')" class="bg-slate-700 text-white hover:bg-slate-600 rounded-md transition duration-150 px-4 py-2">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="bg-red-600 hover:bg-red-500 text-white font-bold rounded-md transition duration-150 px-4 py-2">
                    {{ __('Delete Account') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>

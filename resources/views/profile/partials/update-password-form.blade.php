<section>
    <header class="flex items-center gap-3 mb-6">
        <div class="p-2 bg-brand-pink-soft rounded-xl text-brand-ink">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
        </div>
        <div>
            <h2 class="text-xl font-bold font-display text-brand-ink">
                {{ __('Update Password') }}
            </h2>
            <p class="text-sm text-brand-gray">
                {{ __('Ensure your account is using a long, random password to stay secure.') }}
            </p>
        </div>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="space-y-6">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" :value="__('Current Password')" class="text-brand-ink font-semibold mb-1" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" 
                class="mt-1 block w-full border-brand-gray-light/60 focus:border-brand-pink focus:ring-brand-pink rounded-xl py-3 px-4 bg-gray-50 focus:bg-white" 
                autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <x-input-label for="update_password_password" :value="__('New Password')" class="text-brand-ink font-semibold mb-1" />
                <x-text-input id="update_password_password" name="password" type="password" 
                    class="mt-1 block w-full border-brand-gray-light/60 focus:border-brand-pink focus:ring-brand-pink rounded-xl py-3 px-4 bg-gray-50 focus:bg-white" 
                    autocomplete="new-password" />
                <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="update_password_password_confirmation" :value="__('Confirm Password')" class="text-brand-ink font-semibold mb-1" />
                <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" 
                    class="mt-1 block w-full border-brand-gray-light/60 focus:border-brand-pink focus:ring-brand-pink rounded-xl py-3 px-4 bg-gray-50 focus:bg-white" 
                    autocomplete="new-password" />
                <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
            </div>
        </div>

        <div class="flex items-center gap-4 pt-4 border-t border-gray-100">
            <x-primary-button class="!bg-brand-pink-600 hover:!bg-brand-ink !py-3 !px-6 !rounded-2xl !text-base transition-transform transform active:scale-95">
                {{ __('Update Password') }}
            </x-primary-button>

            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)" class="text-sm text-brand-pink-600 font-semibold flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    {{ __('Saved.') }}
                </p>
            @endif
        </div>
    </form>
</section>
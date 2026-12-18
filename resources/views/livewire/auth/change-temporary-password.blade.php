<div>
    <h1 class="text-xl font-bold text-gray-900">{{ __('Choose your own password') }}</h1>
    <p class="mt-2 text-lg text-gray-800">{{ __('You signed in with a temporary password. Choose a new one to continue.') }}</p>

    <form wire:submit="save" class="mt-4 space-y-4">
        <div>
            <x-input-label for="current_password" :value="__('Temporary password')" />
            <x-password-input wire:model="current_password" id="current_password" name="current_password" class="block mt-1 w-full" autocomplete="current-password" />
            <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" :value="__('New Password')" />
            <x-password-input wire:model="password" id="password" name="password" class="block mt-1 w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-password-input wire:model="password_confirmation" id="password_confirmation" name="password_confirmation" class="block mt-1 w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>
        <div class="flex items-center justify-between">
            <button type="button" wire:click="logout" class="underline">{{ __('Log Out') }}</button>
            <x-primary-button>{{ __('Save password') }}</x-primary-button>
        </div>
    </form>
</div>

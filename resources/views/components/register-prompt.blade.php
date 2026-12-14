@guest
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-center gap-3']) }}>
        <span class="text-base font-semibold text-gray-900">{{ __("Don't have an account?") }}</span>
        <a href="{{ route('register') }}" wire:navigate class="inline-flex rounded-lg px-5 py-2 text-sm font-semibold text-white btn-brand">
            {{ __('Create an account') }}
        </a>
    </div>
@endguest

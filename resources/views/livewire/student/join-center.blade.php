<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Join a Center') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form wire:submit="join" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <p class="text-lg">{{ __('Your account works in every center. Enter the code a training center gave you to join it.') }}</p>
                <div>
                    <x-input-label for="code" :value="__('Center code')" />
                    <x-text-input wire:model="code" id="code" class="block mt-1 w-full uppercase" dir="ltr" maxlength="20" autocomplete="off" />
                    <x-input-error :messages="$errors->get('code')" class="mt-2" />
                </div>
                @if ($joinedName)
                    <div class="rounded-md bg-green-50 px-4 py-3 text-lg text-green-700">{{ __('You joined :name.', ['name' => $joinedName]) }}</div>
                @endif
                <x-primary-button>{{ __('Join') }}</x-primary-button>
            </form>

            @if ($centers->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-medium text-gray-900">{{ __('Your centers') }}</h3>
                    <ul class="mt-3 space-y-2 text-lg">
                        @foreach ($centers as $center)
                            <li><a href="{{ route('centers.show', $center) }}" class="underline">{{ $center->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>

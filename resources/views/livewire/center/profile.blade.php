<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Center settings') }}: {{ $center->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($status)
                <div class="rounded-md bg-green-50 px-4 py-3 text-lg text-green-700">{{ $status }}</div>
            @endif

            <form wire:submit="save" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <h3 class="font-medium text-gray-900">{{ __('Your center page') }}</h3>
                <p class="text-lg">
                    <a href="{{ route('centers.show', $center) }}" class="underline" dir="ltr">{{ route('centers.show', $center) }}</a>
                </p>

                <div>
                    <x-input-label for="logo" :value="__('Logo')" />
                    @if ($center->logoUrl())
                        <div class="mt-2 flex items-center gap-4">
                            <img src="{{ $center->logoUrl() }}" alt="" class="h-16 w-16 object-contain border-2 border-gray-900 rounded">
                            <button type="button" wire:click="removeLogo" class="underline text-red-600">{{ __('Remove logo') }}</button>
                        </div>
                    @endif
                    <input wire:model="logo" id="logo" type="file" accept="image/*" class="mt-2 block">
                    <x-input-error :messages="$errors->get('logo')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="description" :value="__('About the center')" />
                    <textarea wire:model="description" id="description" rows="4" class="rounded-md shadow-sm block mt-1 w-full"></textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="brandColor" :value="__('Your color')" />
                    <div class="mt-1 flex items-center gap-3">
                        <input type="color" value="{{ $brandColor ?: '#111827' }}" x-data x-on:input="$wire.set('brandColor', $event.target.value)" class="h-10 w-16 border-2 border-gray-900 rounded">
                        <x-text-input wire:model="brandColor" id="brandColor" class="w-32" dir="ltr" placeholder="#1d4ed8" />
                    </div>
                    <x-input-error :messages="$errors->get('brandColor')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="mailFromName" :value="__('Sender name on emails to students')" />
                    <x-text-input wire:model="mailFromName" id="mailFromName" class="block mt-1 w-full" placeholder="{{ $center->name }}" />
                    <x-input-error :messages="$errors->get('mailFromName')" class="mt-1" />
                </div>

                <x-primary-button>{{ __('Save') }}</x-primary-button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <h3 class="font-medium text-gray-900">{{ __('QR codes for printing') }}</h3>
                <p class="text-lg">{{ __('Print them on a poster or leaflet. A phone camera opens the link.') }}</p>
                <div class="grid sm:grid-cols-2 gap-6">
                    @foreach (['page' => __('Your center page'), 'register' => __('Registration with your code')] as $type => $label)
                        <div class="text-center space-y-2">
                            <img src="{{ route('center.qr', $type) }}" alt="{{ $label }}" class="mx-auto h-48 w-48 border-2 border-gray-900 rounded bg-white p-2">
                            <div class="font-medium">{{ $label }}</div>
                            <a href="{{ route('center.qr', [$type, 'download' => 1]) }}" class="underline">{{ __('Download the image') }}</a>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-3">
                <h3 class="font-medium text-gray-900">{{ __('Agreement with the main center') }}</h3>
                <p class="text-lg">{{ $termsLabel }}</p>
                @if ($center->terms_notes)
                    <p class="text-lg whitespace-pre-line">{{ $center->terms_notes }}</p>
                @endif
                @if ($licenseState === 'expired')
                    <p class="text-lg font-semibold text-red-700">{{ __('The license ended on :date.', ['date' => $center->license_expires_at->toDateString()]) }}</p>
                @elseif ($licenseState !== 'none')
                    <p class="text-lg">{{ __('The license ends on :date.', ['date' => $center->license_expires_at->toDateString()]) }}</p>
                @endif
                @if ($center->finance_model === 'percentage')
                    <p class="text-lg">{{ __('Net revenue this year') }}: <span dir="ltr">{{ \App\Support\Money::format($period['net']) }}</span></p>
                    <p class="text-lg">{{ __('Still owed so far') }}: <strong dir="ltr">{{ $balance ? \App\Support\Money::format($balance) : __('Nothing') }}</strong></p>
                @endif
                @if ($settlements->isNotEmpty())
                    <table class="min-w-full text-lg">
                        <tbody>
                            @foreach ($settlements as $s)
                                <tr class="border-t"><td class="px-4 py-2" dir="ltr">{{ $s->paid_on->toDateString() }}</td><td class="px-4 py-2" dir="ltr">{{ number_format($s->amount, 2) }} {{ $s->currency }}</td><td class="px-4 py-2">{{ $s->note }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-3">
                <h3 class="font-medium text-gray-900">{{ __('A copy of your data') }}</h3>
                <p class="text-lg">{{ __('Download your members, courses, enrolments and payments as an Excel file.') }}</p>
                <a href="{{ route('center.export') }}" class="inline-block rounded-lg border-2 border-gray-900 px-4 py-2 font-semibold bg-white">{{ __('Download') }}</a>
            </div>
        </div>
    </div>
</div>

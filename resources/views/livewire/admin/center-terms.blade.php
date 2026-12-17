<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Agreement and statement') }}: {{ $center->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <a href="{{ route('admin.centers') }}" class="underline">{{ __('Back to centers') }}</a>

            @if ($status)
                <div class="rounded-md bg-green-50 px-4 py-3 text-lg text-green-700">{{ $status }}</div>
            @endif

            <form wire:submit="saveTerms" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <h3 class="font-medium text-gray-900">{{ __('Agreement with the center') }}</h3>
                <p class="text-gray-800">{{ __('The center is never obliged to pay. Choose what was agreed with it, if anything.') }}</p>

                <div>
                    <x-input-label for="financeModel" :value="__('Terms')" />
                    <select wire:model.live="financeModel" id="financeModel" class="rounded-md shadow-sm block mt-1 w-full">
                        <option value="none">{{ __('No payment owed') }}</option>
                        <option value="percentage">{{ __('A percentage of its net revenue') }}</option>
                        <option value="license">{{ __('An annual license') }}</option>
                    </select>
                </div>

                @if ($financeModel === 'percentage')
                    <div>
                        <x-input-label for="sharePercent" :value="__('Percentage')" />
                        <x-text-input wire:model="sharePercent" id="sharePercent" type="number" step="0.01" min="0" max="100" class="block mt-1 w-full" dir="ltr" />
                        <x-input-error :messages="$errors->get('sharePercent')" class="mt-1" />
                    </div>
                @elseif ($financeModel === 'license')
                    <div class="grid sm:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="licenseFee" :value="__('Yearly fee')" />
                            <x-text-input wire:model="licenseFee" id="licenseFee" type="number" step="0.01" min="0" class="block mt-1 w-full" dir="ltr" />
                            <x-input-error :messages="$errors->get('licenseFee')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="licenseCurrency" :value="__('Currency')" />
                            <select wire:model="licenseCurrency" id="licenseCurrency" class="rounded-md shadow-sm block mt-1 w-full">
                                @foreach ($currencies as $code) <option value="{{ $code }}">{{ $code }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="licenseExpiresAt" :value="__('License ends on')" />
                            <x-text-input wire:model="licenseExpiresAt" id="licenseExpiresAt" type="date" class="block mt-1 w-full" dir="ltr" />
                            <x-input-error :messages="$errors->get('licenseExpiresAt')" class="mt-1" />
                        </div>
                    </div>
                @endif

                <div>
                    <x-input-label for="termsNotes" :value="__('Notes about the agreement')" />
                    <textarea wire:model="termsNotes" id="termsNotes" rows="3" class="rounded-md shadow-sm block mt-1 w-full"></textarea>
                </div>

                <x-primary-button>{{ __('Save terms') }}</x-primary-button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-3">
                <h3 class="font-medium text-gray-900">{{ __('Where things stand') }}</h3>
                <p class="text-lg">{{ app(\App\Services\Centers\CenterStatement::class)->termsLabel($center) }}</p>
                @if ($licenseState === 'expired')
                    <p class="text-lg font-semibold text-red-700">{{ __('The license ended on :date.', ['date' => $center->license_expires_at->toDateString()]) }}</p>
                @elseif ($licenseState === 'expiring')
                    <p class="text-lg font-semibold text-amber-700">{{ __('The license ends on :date.', ['date' => $center->license_expires_at->toDateString()]) }}</p>
                @elseif ($licenseState === 'valid')
                    <p class="text-lg">{{ __('The license is valid until :date.', ['date' => $center->license_expires_at->toDateString()]) }}</p>
                @endif
                <p class="text-lg">{{ __('Still owed so far') }}: <strong>{{ $balance ? \App\Support\Money::format($balance) : __('Nothing') }}</strong></p>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <h3 class="font-medium text-gray-900">{{ __('Statement for a period') }}</h3>
                <div class="flex flex-wrap gap-4">
                    <div><x-input-label for="startDate" :value="__('From')" /><x-text-input wire:model.live="startDate" id="startDate" type="date" class="block mt-1" dir="ltr" /></div>
                    <div><x-input-label for="endDate" :value="__('To')" /><x-text-input wire:model.live="endDate" id="endDate" type="date" class="block mt-1" dir="ltr" /></div>
                </div>
                <table class="min-w-full text-lg">
                    <tbody>
                        @foreach ([__('Payments received by the center') => $period['gross'], __('Refunded') => $period['refunded'], __('Net revenue') => $period['net'], __('Share due') => $period['due'], __('Paid to the main center') => $period['paid']] as $label => $values)
                            <tr class="border-t"><td class="px-4 py-2">{{ $label }}</td><td class="px-4 py-2" dir="ltr">{{ \App\Support\Money::format($values) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <h3 class="font-medium text-gray-900">{{ __('Payments from the center') }}</h3>
                <form wire:submit="recordSettlement" class="grid sm:grid-cols-5 gap-3 items-start">
                    <div>
                        <x-input-label for="amount" :value="__('Amount')" />
                        <x-text-input wire:model="amount" id="amount" type="number" step="0.01" min="0" class="block mt-1 w-full" dir="ltr" />
                        <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="currency" :value="__('Currency')" />
                        <select wire:model="currency" id="currency" class="rounded-md shadow-sm block mt-1 w-full">
                            @foreach ($currencies as $code) <option value="{{ $code }}">{{ $code }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="paidOn" :value="__('Date')" />
                        <x-text-input wire:model="paidOn" id="paidOn" type="date" class="block mt-1 w-full" dir="ltr" />
                    </div>
                    <div>
                        <x-input-label for="note" :value="__('Note')" />
                        <x-text-input wire:model="note" id="note" class="block mt-1 w-full" />
                    </div>
                    <div class="mt-6"><x-primary-button>{{ __('Record payment') }}</x-primary-button></div>
                </form>

                <table class="min-w-full text-lg">
                    <tbody>
                        @forelse ($settlements as $s)
                            <tr class="border-t" wire:key="s-{{ $s->id }}">
                                <td class="px-4 py-2" dir="ltr">{{ $s->paid_on->toDateString() }}</td>
                                <td class="px-4 py-2" dir="ltr">{{ number_format($s->amount, 2) }} {{ $s->currency }}</td>
                                <td class="px-4 py-2">{{ $s->note }}</td>
                                <td class="px-4 py-2"><button type="button" wire:click="deleteSettlement({{ $s->id }})" wire:confirm="{{ __('Delete this payment record?') }}" class="underline text-red-600">{{ __('Delete') }}</button></td>
                            </tr>
                        @empty
                            <tr><td class="px-4 py-3">{{ __('No payments recorded.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

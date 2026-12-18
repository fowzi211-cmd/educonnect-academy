<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Lecturer payouts') }}: {{ $center->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($status)
                <div class="rounded-md bg-green-50 px-4 py-3 text-lg text-green-700">{{ $status }}</div>
            @endif

            <form wire:submit="saveShare" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-3">
                <h3 class="font-medium text-gray-900">{{ __('The lecturers\' share') }}</h3>
                <p class="text-lg">{{ __('The percentage of a course\'s net revenue that goes to its main lecturer. Leave it empty if you settle with your lecturers outside the platform.') }}</p>
                <div class="flex items-end gap-3">
                    <div>
                        <x-input-label for="sharePercent" :value="__('Percentage')" />
                        <x-text-input wire:model="sharePercent" id="sharePercent" type="number" step="0.01" min="0" max="100" class="block mt-1" dir="ltr" />
                        <x-input-error :messages="$errors->get('sharePercent')" class="mt-1" />
                    </div>
                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-lg">
                    <thead class="bg-gray-50">
                        <tr>
                            @foreach ([__('Lecturer'), __('Net revenue of their courses'), __('Their share'), __('Paid'), __('Still owed')] as $heading)
                                <th class="px-4 py-2 text-start font-medium">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr class="border-t">
                                <td class="px-4 py-3 font-medium">{{ $row['user']->name }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ \App\Support\Money::format($row['net']) }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ $center->lecturer_share_percent !== null ? \App\Support\Money::format($row['due']) : '—' }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ \App\Support\Money::format($row['paid']) }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ $row['balance'] ? \App\Support\Money::format($row['balance']) : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center">{{ __('No lecturers with courses yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <h3 class="font-medium text-gray-900">{{ __('Record a payment to a lecturer') }}</h3>
                <form wire:submit="recordPayment" class="grid sm:grid-cols-5 gap-3 items-start">
                    <div>
                        <x-input-label for="userId" :value="__('Lecturer')" />
                        <select wire:model="userId" id="userId" class="rounded-md shadow-sm block mt-1 w-full">
                            <option value="">—</option>
                            @foreach ($lecturers as $lecturer) <option value="{{ $lecturer->id }}">{{ $lecturer->name }}</option> @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('userId')" class="mt-1" />
                    </div>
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
                    <div class="mt-6"><x-primary-button>{{ __('Record payment') }}</x-primary-button></div>
                </form>

                <table class="min-w-full text-lg">
                    <tbody>
                        @forelse ($payments as $payment)
                            <tr class="border-t" wire:key="p-{{ $payment->id }}">
                                <td class="px-4 py-2" dir="ltr">{{ $payment->paid_on->toDateString() }}</td>
                                <td class="px-4 py-2">{{ $payment->user?->name }}</td>
                                <td class="px-4 py-2" dir="ltr">{{ number_format($payment->amount, 2) }} {{ $payment->currency }}</td>
                                <td class="px-4 py-2">{{ $payment->note }}</td>
                                <td class="px-4 py-2"><button type="button" wire:click="deletePayment({{ $payment->id }})" wire:confirm="{{ __('Delete this payment record?') }}" class="underline text-red-600">{{ __('Delete') }}</button></td>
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

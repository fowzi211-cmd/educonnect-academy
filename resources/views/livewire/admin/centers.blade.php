<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Training Centers') }}</h2>
        <a href="{{ route('admin.centers.overview') }}" class="mt-2 inline-block underline">{{ __('Centers overview') }}</a>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($credentials)
                <div class="border-2 border-gray-900 rounded-lg bg-amber-50 p-6 space-y-3" style="background:#fef3c7">
                    <h3 class="font-semibold text-lg">{{ __('Temporary password for :center', ['center' => $credentials['center']]) }}</h3>
                    <p class="text-lg">{{ __('It is shown only now. Send it to the administrator; they must choose their own password at first sign-in.') }}</p>
                    <p class="text-lg">{{ __('It works until :date. After that, issue a new one.', ['date' => $credentials['until']]) }}</p>
                    <pre dir="ltr" class="bg-white border border-gray-900 rounded p-3 text-lg whitespace-pre-wrap select-all">{{ $credentials['url'] }}
{{ $credentials['email'] }}
{{ $credentials['password'] }}</pre>
                    <button type="button" wire:click="clearCredentials" class="underline">{{ __('I have copied it') }}</button>
                </div>
            @endif

            <form wire:submit="create" class="bg-white shadow-sm sm:rounded-lg p-6 grid sm:grid-cols-3 gap-4 items-start">
                <h3 class="font-medium text-gray-900 sm:col-span-3">{{ __('Open a new center') }}</h3>
                <div>
                    <x-input-label for="name" :value="__('Center name')" />
                    <x-text-input wire:model="name" id="name" class="block mt-1 w-full" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="adminName" :value="__('Center administrator name')" />
                    <x-text-input wire:model="adminName" id="adminName" class="block mt-1 w-full" />
                    <x-input-error :messages="$errors->get('adminName')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="adminEmail" :value="__('Center administrator email')" />
                    <x-text-input wire:model="adminEmail" id="adminEmail" type="email" dir="ltr" class="block mt-1 w-full" />
                    <x-input-error :messages="$errors->get('adminEmail')" class="mt-1" />
                </div>
                <div class="sm:col-span-3">
                    <label class="flex items-center gap-2 mb-3">
                        <input type="checkbox" wire:model="temporaryPassword" class="rounded">
                        {{ __('Do not email: give me a temporary password to hand over myself') }}
                    </label>
                    <p class="text-sm text-gray-600 mb-3">{{ __('The administrator gets an email to set a password. They run the center: its courses, members, enrolments and payments.') }}</p>
                    <x-primary-button>{{ __('Create center') }}</x-primary-button>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-lg">
                    <thead class="bg-gray-50">
                        <tr>
                            @foreach ([__('Center'), __('Join code'), __('Members'), __('Courses'), __('Terms'), __('Still owed'), __('Status'), ''] as $heading)
                                <th class="px-4 py-2 text-start font-medium">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($centers as $center)
                            <tr wire:key="center-{{ $center->id }}">
                                <td class="px-4 py-3">
                                    @if ($editingId === $center->id)
                                        <form wire:submit="saveEdit" class="flex gap-2 items-center">
                                            <x-text-input wire:model="editingName" class="block w-full" />
                                            <x-primary-button>{{ __('Save') }}</x-primary-button>
                                            <x-secondary-button wire:click="$set('editingId', null)">{{ __('Cancel') }}</x-secondary-button>
                                        </form>
                                    @else
                                        <span class="font-medium">{{ $center->name }}</span>
                                        @if ($center->is_mother)
                                            <span class="ms-1 text-sm">({{ __('Mother center') }})</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-mono" dir="ltr">{{ $center->join_code }}</td>
                                <td class="px-4 py-3">{{ $memberCounts[$center->id] ?? 0 }}</td>
                                <td class="px-4 py-3">{{ $courseCounts[$center->id] ?? 0 }}</td>
                                <td class="px-4 py-3">{{ $center->is_mother ? '—' : $statements->termsLabel($center) }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ $center->is_mother ? '—' : ($balances[$center->id] ? \App\Support\Money::format($balances[$center->id]) : '—') }}</td>
                                <td class="px-4 py-3">{{ $center->is_active ? __('Active') : __('Suspended') }}</td>
                                <td class="px-4 py-3">
                                  <div class="flex flex-wrap gap-2 min-w-[18rem] w-[22rem]">
                                    <button type="button" wire:click="startEdit({{ $center->id }})" class="underline">{{ __('Rename') }}</button>
                                    <button type="button" wire:click="newCode({{ $center->id }})" wire:confirm="{{ __('Change the join code? The old code stops working.') }}" class="underline text-amber-700">{{ __('New code') }}</button>
                                    @unless ($center->is_mother)
                                        <button type="button" wire:click="temporaryPasswordFor({{ $center->id }})" wire:confirm="{{ __('Give the center administrator a new temporary password? Their current password stops working.') }}" class="underline text-purple-700">{{ __('Temporary password') }}</button>
                                        <a href="{{ route('admin.centers.terms', $center) }}" class="underline text-blue-700">{{ __('Agreement') }}</a>
                                        <a href="{{ route('admin.centers.export', $center) }}" class="underline">{{ __('Export') }}</a>
                                        <button type="button" wire:click="enter({{ $center->id }})" class="underline text-green-700">{{ __('Enter center') }}</button>
                                        <button type="button" wire:click="toggleActive({{ $center->id }})" class="underline text-red-600">{{ $center->is_active ? __('Suspend') : __('Activate') }}</button>
                                    @endunless
                                  </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

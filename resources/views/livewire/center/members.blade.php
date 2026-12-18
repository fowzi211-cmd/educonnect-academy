<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Members') }}: {{ $center->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-3">
                <p class="text-lg">{{ __('Join code') }}: <span class="font-mono font-semibold" dir="ltr">{{ $center->join_code }}</span></p>
                <p class="text-sm text-gray-600">{{ __('Students register on the site and enter this code to join the center.') }}</p>
            </div>

            @if ($status)
                <div class="rounded-md bg-green-50 px-4 py-3 text-lg text-green-700">{{ $status }}</div>
            @endif

            <form wire:submit="add" class="bg-white shadow-sm sm:rounded-lg p-6 grid sm:grid-cols-4 gap-4 items-start">
                <div>
                    <x-input-label for="name" :value="__('Name')" />
                    <x-text-input wire:model="name" id="name" class="block mt-1 w-full" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input wire:model="email" id="email" type="email" dir="ltr" class="block mt-1 w-full" />
                    <x-input-error :messages="$errors->get('email')" class="mt-1" />
                </div>
                <label class="flex items-center gap-2 mt-7">
                    <input type="checkbox" wire:model="asLecturer" class="rounded"> {{ __('Lecturer') }}
                </label>
                <div class="mt-6"><x-primary-button>{{ __('Add member') }}</x-primary-button></div>
            </form>

            @if ($bioFor)
                <form wire:submit="saveBio" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-3">
                    <x-input-label for="bio" :value="__('What the center page says about this lecturer')" />
                    <textarea wire:model="bio" id="bio" rows="4" class="rounded-md shadow-sm block w-full"></textarea>
                    <x-input-error :messages="$errors->get('bio')" />
                    <div class="flex gap-3">
                        <x-primary-button>{{ __('Save') }}</x-primary-button>
                        <button type="button" wire:click="$set('bioFor', null)" class="underline">{{ __('Cancel') }}</button>
                    </div>
                </form>
            @endif

            <div class="flex">
                <x-text-input wire:model.live.debounce.400ms="search" placeholder="{{ __('Search by name or email') }}" class="flex-1" />
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-lg">
                    <thead class="bg-gray-50">
                        <tr>
                            @foreach ([__('Name'), __('Email'), __('Role'), ''] as $heading)
                                <th class="px-4 py-2 text-start font-medium">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($members as $member)
                            <tr wire:key="member-{{ $member->id }}">
                                <td class="px-4 py-3 font-medium">{{ $member->name }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ $member->email }}</td>
                                <td class="px-4 py-3">
                                    @if ($member->pivot->is_admin) {{ __('Center administrator') }}@if ($member->pivot->is_lecturer), {{ __('Lecturer') }}@endif
                                    @elseif ($member->pivot->is_lecturer) {{ __('Lecturer') }}
                                    @else {{ __('Student') }} @endif
                                </td>
                                <td class="px-4 py-3">
                                  <div class="flex flex-wrap gap-2 min-w-[16rem] w-[20rem]">
                                    {{-- The administrator may teach in their own center; they change only their own teaching role. --}}
                                    @if ($member->pivot->is_admin && $member->id === auth()->id())
                                        <button type="button" wire:click="toggleLecturer({{ $member->id }})" class="underline">
                                            {{ $member->pivot->is_lecturer ? __('Stop teaching in this center') : __('Teach in this center') }}
                                        </button>
                                        @if ($member->pivot->is_lecturer)
                                            <button type="button" wire:click="editBio({{ $member->id }})" class="underline">{{ __('Public bio') }}</button>
                                        @endif
                                    @endif
                                    @unless ($member->pivot->is_admin)
                                        <button type="button" wire:click="toggleLecturer({{ $member->id }})" class="underline">
                                            {{ $member->pivot->is_lecturer ? __('Remove lecturer role') : __('Make lecturer') }}
                                        </button>
                                        @if ($member->pivot->is_lecturer)
                                            <button type="button" wire:click="editBio({{ $member->id }})" class="underline">{{ __('Public bio') }}</button>
                                        @endif
                                        <button type="button" wire:click="sendLink({{ $member->id }})" class="underline">{{ __('Send password link') }}</button>
                                        <button type="button" wire:click="remove({{ $member->id }})" wire:confirm="{{ __('Remove this person from the center?') }}" class="underline text-red-600">{{ __('Remove') }}</button>
                                    @endunless
                                  </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center">{{ __('No members yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $members->links() }}
        </div>
    </div>
</div>

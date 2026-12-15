<div>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Students') }}: {{ $course->title }}</h2>
            <a href="{{ route('lecturer.courses.index') }}" wire:navigate class="text-lg underline">{{ __('Back to My Courses') }}</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-wrap items-center gap-3">
                <span class="text-lg font-semibold">{{ __('Registered students: :count', ['count' => $total]) }}</span>
                <x-text-input wire:model.live.debounce.400ms="search" placeholder="{{ __('Search by name or email') }}" class="flex-1 min-w-[200px]" />
                <x-primary-button type="button" wire:click="compose" :disabled="$total === 0">&#9993; {{ __('Email all students') }}</x-primary-button>
                <x-secondary-button wire:click="export" :disabled="$total === 0">&#11015; {{ __('Download Excel') }}</x-secondary-button>
            </div>

            @if ($sentStatus)
                <div class="rounded-md bg-green-50 px-4 py-3 text-lg text-green-700">{{ $sentStatus }}</div>
            @endif

            @if ($composing)
                <form wire:submit="send" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                    <h3 class="font-medium text-gray-900">
                        {{ $recipient ? __('Email to :name', ['name' => $recipient->name]) : __('Email to all :count students', ['count' => $total]) }}
                    </h3>
                    <p class="text-sm text-gray-600">{{ __('Sent from the official address. Replies come to your email. Each student receives a separate message.') }}</p>
                    <div>
                        <x-input-label for="subject" :value="__('Subject')" />
                        <x-text-input wire:model="subject" id="subject" class="block mt-1 w-full" />
                        <x-input-error :messages="$errors->get('subject')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="message" :value="__('Message')" />
                        <textarea wire:model="message" id="message" rows="6" class="rounded-md shadow-sm block mt-1 w-full"></textarea>
                        <x-input-error :messages="$errors->get('message')" class="mt-1" />
                    </div>
                    <div class="flex gap-2">
                        <x-primary-button wire:loading.attr="disabled" wire:target="send">{{ __('Send') }}</x-primary-button>
                        <x-secondary-button wire:click="cancelCompose">{{ __('Cancel') }}</x-secondary-button>
                        <span wire:loading wire:target="send" class="self-center text-sm">{{ __('Sending…') }}</span>
                    </div>
                </form>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-lg">
                    <thead class="bg-gray-50">
                        <tr>
                            @foreach ([__('Name'), __('Email'), __('Mobile Number'), __('Enrolled'), __('Progress'), __('Assessment results'), __('Messaging')] as $heading)
                                <th class="px-4 py-2 text-start font-medium">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($enrolments as $enrolment)
                            @php
                                $student = $enrolment->user;
                                $phone = $student->profile?->mobile_number;
                                $whatsapp = \App\Support\WhatsApp::link($phone, $student->profile?->country);
                                $progress = $course->videoProgressPercentFor($student);
                            @endphp
                            <tr wire:key="student-{{ $enrolment->id }}">
                                <td class="px-4 py-3 font-medium">{{ $student->name }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ $student->email }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ $phone ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $enrolment->enrolled_at?->format('Y-m-d') }}</td>
                                <td class="px-4 py-3">{{ $progress === null ? '—' : $progress.'%' }}</td>
                                <td class="px-4 py-3">
                                    @php $mine = $results['students'][$student->id]; @endphp
                                    @forelse ($mine['items'] as $item)
                                        <div class="flex items-center justify-between gap-3 whitespace-nowrap">
                                            <span>{{ $item['title'] }}</span>
                                            <span @class([
                                                'font-semibold',
                                                'text-green-700' => $item['tone'] === 'good',
                                                'text-red-700' => $item['tone'] === 'bad',
                                                'text-amber-700' => $item['tone'] === 'wait',
                                            ])>{{ $item['value'] }}</span>
                                        </div>
                                    @empty
                                        <span class="text-gray-600">{{ __('This course has no assessments yet.') }}</span>
                                    @endforelse
                                    @if ($mine['average'] !== null)
                                        <div class="mt-1 border-t border-gray-300 pt-1 font-semibold">{{ __('Average') }}: {{ $mine['average'] }}%</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($whatsapp)
                                        <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-block rounded-lg border-2 border-gray-900 px-3 py-1 font-semibold text-white" style="background-color:#15803d">
                                            {{ __('WhatsApp') }}
                                        </a>
                                    @endif
                                    <button type="button" wire:click="compose({{ $student->id }})"
                                            class="inline-block rounded-lg border-2 border-gray-900 px-3 py-1 font-semibold text-white" style="background-color:#1d4ed8">
                                        {{ __('Email') }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center">{{ __('No students are registered in this course yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $enrolments->links() }}
        </div>
    </div>
</div>

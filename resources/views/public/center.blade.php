<x-public-layout :title="$title" :description="$description" :image="$image ?? null">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="flex flex-wrap items-center gap-6 border-2 border-gray-900 rounded-lg p-6 bg-white" style="border-top: 10px solid {{ $center->accent() }}">
            @if ($center->logoUrl())
                <img src="{{ $center->logoUrl() }}" alt="{{ $center->name }}" class="h-24 w-24 object-contain">
            @endif
            <div class="flex-1 min-w-[220px]">
                <h1 class="text-3xl font-bold" style="color: {{ $center->accent() }}">{{ $center->name }}</h1>
                @if ($center->description)
                    <p class="mt-2 text-lg text-gray-800 whitespace-pre-line">{{ $center->description }}</p>
                @endif
            </div>
            <div class="flex flex-col gap-2">
                @auth
                    <a href="{{ route('join-center') }}" wire:navigate class="rounded-lg border-2 border-gray-900 px-4 py-2 text-center font-semibold bg-white">{{ __('Join this center') }}</a>
                @else
                    <a href="{{ route('register') }}" wire:navigate class="rounded-lg border-2 border-gray-900 px-4 py-2 text-center font-semibold bg-white">{{ __('Register with the center code') }}</a>
                    <p class="max-w-[14rem] text-center text-sm text-gray-800">{{ __('Enter the center code in the registration form.') }}</p>
                    <a href="{{ route('login') }}" wire:navigate class="underline text-center">{{ __('Log in') }}</a>
                @endauth
            </div>
        </div>

        @if ($lecturers->isNotEmpty())
            <h2 class="mt-10 text-2xl font-bold text-gray-900">{{ __('Our lecturers') }}</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                @foreach ($lecturers as $lecturer)
                    <a href="{{ route('centers.lecturers.show', [$center, $lecturer]) }}" wire:navigate class="flex items-center gap-3 rounded-lg border-2 border-gray-900 px-4 py-2 bg-white font-medium">
                        <span class="h-9 w-9 rounded-full flex items-center justify-center text-white" style="background: {{ $center->accent() }}">{{ mb_substr($lecturer->name, 0, 1) }}</span>
                        {{ $lecturer->name }}
                    </a>
                @endforeach
            </div>
        @endif

        <h2 class="mt-10 text-2xl font-bold text-gray-900">{{ __('Courses of this center') }}</h2>
        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse ($courses as $course)
                <a href="{{ route('centers.courses.show', [$center, $course->slug]) }}" wire:navigate class="block bg-white border-2 border-gray-900 rounded-lg overflow-hidden">
                    @if ($course->image_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($course->image_path) }}" alt="{{ $course->title }}" class="h-40 w-full object-cover">
                    @endif
                    <div class="p-4">
                        <div class="text-sm text-gray-800">{{ $course->category?->name }}</div>
                        <h3 class="mt-1 font-semibold text-gray-900">{{ $course->title }}</h3>
                        <p class="mt-1 text-gray-800 line-clamp-2">{{ $course->short_description }}</p>
                        <div class="mt-3 flex items-center justify-between">
                            <span>{{ $course->lecturers->first()?->name }}</span>
                            <span class="font-semibold">{{ $course->monthly_price ? number_format($course->monthly_price, 2).' '.$course->currency.'/'.__('mo') : __('Free') }}</span>
                        </div>
                    </div>
                </a>
            @empty
                <p class="col-span-full text-center text-gray-800 py-10">{{ __('This center has no published courses yet.') }}</p>
            @endforelse
        </div>
    </div>
</x-public-layout>

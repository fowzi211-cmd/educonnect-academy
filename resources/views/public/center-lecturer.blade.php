<x-public-layout :title="$title" :description="$description" :image="$image">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <nav class="text-sm text-gray-600 mb-4">
            <a href="{{ route('centers.show', $center) }}" wire:navigate class="hover:text-gray-900">{{ $center->name }}</a>
            <span class="mx-1">/</span>
            <span>{{ $lecturer->name }}</span>
        </nav>

        <div class="flex flex-wrap items-center gap-6 border-2 border-gray-900 rounded-lg p-6 bg-white" style="border-top: 10px solid {{ $center->accent() }}">
            <div class="h-20 w-20 rounded-full flex items-center justify-center text-3xl text-white" style="background: {{ $center->accent() }}">{{ mb_substr($lecturer->name, 0, 1) }}</div>
            <div class="flex-1 min-w-[220px]">
                <h1 class="text-3xl font-bold text-gray-900">{{ $lecturer->name }}</h1>
                <p class="text-lg text-gray-800">{{ __('Lecturer at :center', ['center' => $center->name]) }}</p>
                @if ($lecturer->pivot->bio)
                    <p class="mt-3 text-lg text-gray-800 whitespace-pre-line">{{ $lecturer->pivot->bio }}</p>
                @endif
            </div>
        </div>

        <h2 class="mt-10 text-2xl font-bold text-gray-900">{{ __('Courses') }}</h2>
        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-6">
            @forelse ($courses as $course)
                <a href="{{ route('centers.courses.show', [$center, $course->slug]) }}" wire:navigate class="block bg-white border-2 border-gray-900 rounded-lg p-4">
                    <div class="text-sm text-gray-800">{{ $course->category?->name }}</div>
                    <h3 class="mt-1 font-semibold text-gray-900">{{ $course->title }}</h3>
                    <p class="mt-1 text-gray-800 line-clamp-2">{{ $course->short_description }}</p>
                </a>
            @empty
                <p class="col-span-full text-gray-800">{{ __('No published courses yet.') }}</p>
            @endforelse
        </div>
    </div>
</x-public-layout>

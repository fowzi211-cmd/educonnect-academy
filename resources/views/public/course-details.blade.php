<x-public-layout :title="$title" :description="$description" :image="$course->image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($course->image_path) : null">
    @php
        $hours = intdiv($totalSeconds, 3600);
        $minutes = intdiv($totalSeconds % 3600, 60);
        $isCenterCourse = $course->center && ! $course->center->is_mother;
        $centerLecturers = $isCenterCourse ? $course->center->lecturers()->get()->keyBy('id') : collect();
        // The long text is only worth showing when it says more than the short line above it.
        $about = trim((string) $course->full_description);
        $showAbout = $about !== '' && $about !== trim((string) $course->short_description) && $about !== trim((string) $course->title);
        $languageLabel = $course->teaching_language === 'both' ? __('Arabic and English') : ($course->teaching_language === 'ar' ? __('Arabic') : __('English'));
        $levelLabel = $course->level ? __(ucfirst($course->level)) : null;
        $formatLabel = $course->delivery_format ? __(ucfirst($course->delivery_format)) : null;
        $card = 'border-2 border-gray-900 rounded-lg bg-white';
    @endphp

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <nav class="text-sm text-gray-800 mb-4">
            <a href="{{ route('courses.index') }}" wire:navigate class="hover:underline">{{ __('Course Catalogue') }}</a>
            <span class="mx-1">/</span>
            <span>{{ $course->title }}</span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
            {{-- Main column --}}
            <div class="lg:col-span-2 space-y-8">
                <div>
                    @if ($isCenterCourse)
                        <a href="{{ route('centers.show', $course->center) }}" wire:navigate class="mb-4 flex w-fit items-center gap-3 rounded-lg border-2 border-gray-900 px-3 py-2 bg-white" style="border-inline-start: 10px solid {{ $course->center->accent() }}">
                            @if ($course->center->logoUrl())
                                <img src="{{ $course->center->logoUrl() }}" alt="{{ $course->center->name }}" class="h-8 w-8 object-contain">
                            @endif
                            <span>{{ __('Offered by') }} <strong>{{ $course->center->name }}</strong></span>
                        </a>
                    @endif

                    @if ($course->image_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($course->image_path) }}" alt="{{ $course->title }}" class="w-full h-64 object-cover rounded-lg border-2 border-gray-900">
                    @endif

                    <div class="mt-5 flex flex-wrap items-center gap-2 text-sm">
                        @if ($course->category)
                            <span class="inline-flex items-center rounded-full border-2 border-gray-900 px-3 py-0.5 bg-white font-medium">{{ $course->category->name }}</span>
                        @endif
                        @if ($levelLabel) <span class="inline-flex items-center rounded-full px-3 py-0.5 bg-gray-100 text-gray-900">{{ $levelLabel }}</span> @endif
                        @if ($formatLabel) <span class="inline-flex items-center rounded-full px-3 py-0.5 bg-gray-100 text-gray-900">{{ $formatLabel }}</span> @endif
                        <span class="inline-flex items-center rounded-full px-3 py-0.5 bg-gray-100 text-gray-900">{{ $languageLabel }}</span>
                    </div>

                    <h1 class="mt-3 text-3xl font-bold text-gray-900">{{ $course->title }}</h1>
                    @if ($course->short_description && trim($course->short_description) !== trim($course->title))
                        <p class="mt-2 text-lg text-gray-800">{{ $course->short_description }}</p>
                    @endif
                </div>

                {{-- Facts at a glance: only what this course really has --}}
                @php
                    $facts = array_values(array_filter([
                        $lessonCount ? [$lessonCount, trans_choice('{1} lesson|[2,*] lessons', $lessonCount)] : null,
                        $totalSeconds >= 60 ? [($hours ? $hours.' '.__('h').' ' : '').$minutes.' '.__('min'), __('of recorded video')] : null,
                        $upcomingCount ? [$upcomingCount, trans_choice('{1} upcoming live class|[2,*] upcoming live classes', $upcomingCount)] : null,
                        $quizCount ? [$quizCount, trans_choice('{1} quiz|[2,*] quizzes', $quizCount)] : null,
                        $assignmentCount ? [$assignmentCount, trans_choice('{1} assignment|[2,*] assignments', $assignmentCount)] : null,
                    ]));
                @endphp
                @if ($facts)
                    <div class="grid grid-cols-2 {{ count($facts) >= 4 ? 'sm:grid-cols-4' : (count($facts) === 3 ? 'sm:grid-cols-3' : 'sm:grid-cols-2') }} gap-3">
                        @foreach ($facts as [$value, $label])
                            <div class="{{ $card }} px-4 py-3 text-center">
                                <div class="text-2xl font-bold text-gray-900">{{ $value }}</div>
                                <div class="text-sm text-gray-800">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($showAbout)
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">{{ __('About this course') }}</h2>
                        <p class="mt-2 text-lg text-gray-800 whitespace-pre-line">{{ $about }}</p>
                    </section>
                @endif

                {{-- What the student receives --}}
                @php
                    $gets = array_filter([
                        $videoCount ? __('Recorded video lessons you can rewatch any time') : null,
                        $upcomingCount ? __('Live classes with the lecturer') : null,
                        ($quizCount || $assignmentCount) ? __('Quizzes and assignments with feedback') : null,
                        $course->certificate_available ? __('A certificate when you complete the course') : null,
                        __('Discussions with the lecturer and other students'),
                    ]);
                @endphp
                {{-- One generic line is not worth a heading; the section appears once the course has real features. --}}
                @if (count($gets) > 1)
                <section>
                    <h2 class="text-xl font-bold text-gray-900">{{ __('What you get') }}</h2>
                    <ul class="mt-3 grid sm:grid-cols-2 gap-x-6 gap-y-2 text-lg text-gray-800">
                        @foreach ($gets as $item)
                            <li class="flex gap-2"><span aria-hidden="true">&#10003;</span><span>{{ $item }}</span></li>
                        @endforeach
                    </ul>
                </section>
                @endif

                {{-- Course content: titles only --}}
                @if ($course->sections->isNotEmpty() && $lessonCount)
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">{{ __('Course content') }}</h2>
                        <div class="mt-3 space-y-3">
                            @foreach ($course->sections as $section)
                                <details class="{{ $card }}" @if ($loop->first) open @endif>
                                    <summary class="cursor-pointer px-4 py-3 font-semibold text-gray-900 flex justify-between gap-4">
                                        <span>{{ $section->title }}</span>
                                        <span class="font-normal text-gray-800 whitespace-nowrap">{{ trans_choice('{0} no lessons|{1} 1 lesson|[2,*] :count lessons', $section->lessons->count(), ['count' => $section->lessons->count()]) }}</span>
                                    </summary>
                                    <ul class="border-t-2 border-gray-900 divide-y divide-gray-300">
                                        @foreach ($section->lessons as $lesson)
                                            <li class="px-4 py-2 flex justify-between gap-4 text-gray-900">
                                                <span>{{ $lesson->title }}</span>
                                                <span class="text-sm text-gray-800 whitespace-nowrap">
                                                    {{ $lesson->content_type === \App\Models\Lesson::TYPE_VIDEO ? __('Video') : __('Reading') }}
                                                    @if ($lesson->video?->duration_seconds)
                                                        &middot; {{ max(1, intdiv($lesson->video->duration_seconds, 60)) }} {{ __('min') }}
                                                    @endif
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endforeach
                        </div>
                        <p class="mt-2 text-sm text-gray-800">{{ __('The lessons open after you subscribe.') }}</p>
                    </section>
                @endif

                @if ($upcomingClasses->isNotEmpty())
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">{{ __('Next live classes') }}</h2>
                        <ul class="mt-3 {{ $card }} divide-y divide-gray-300">
                            @foreach ($upcomingClasses as $class)
                                <li class="px-4 py-3 flex flex-wrap justify-between gap-2">
                                    <span class="font-medium text-gray-900">{{ $class->title }}</span>
                                    <span class="text-gray-800" dir="ltr">{{ $class->starts_at->format('Y-m-d H:i') }} ({{ config('app.timezone') }})</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            {{-- Side column: enrolment first, then the lecturer --}}
            <aside class="space-y-6 lg:sticky lg:top-24">
                <div class="{{ $card }} p-5">
                    <div class="text-3xl font-bold text-gray-900">
                        {{ $course->monthly_price ? number_format($course->monthly_price, 2).' '.$course->currency : __('Free') }}
                        @if ($course->monthly_price) <span class="text-base font-normal">/ {{ __('month') }}</span> @endif
                    </div>
                    @if ($course->trial_period_days)
                        <div class="text-gray-800">{{ __(':days-day free trial', ['days' => $course->trial_period_days]) }}</div>
                    @endif

                    <h3 class="mt-4 font-semibold text-gray-900">{{ __('Enrollment') }}</h3>

                    @auth
                        @if ($course->isAccessibleBy(auth()->user()))
                            <p class="mt-1 text-gray-800">{{ __('You already have access to this course.') }}</p>
                            <a href="{{ route('my-courses.classroom', $course) }}" wire:navigate class="mt-3 inline-block rounded-md px-4 py-2 font-medium text-white bg-gray-900 hover:bg-gray-700">
                                {{ __('Go to Classroom') }}
                            </a>
                        @else
                            <p class="mt-1 text-gray-800">{{ __('Subscribe to get full access to this course.') }}</p>
                            <a href="{{ route('checkout.show', $course) }}" wire:navigate class="mt-3 inline-block rounded-md px-4 py-2 font-medium text-white bg-gray-900 hover:bg-gray-700">
                                {{ __('Subscribe Now') }}
                            </a>
                        @endif
                    @else
                        <p class="mt-1 text-gray-800">{{ __('Log in to subscribe to this course.') }}</p>
                        <a href="{{ route('login') }}" wire:navigate class="mt-3 inline-block rounded-md px-4 py-2 font-medium text-white bg-gray-900">
                            {{ __('Log in') }}
                        </a>
                        <x-register-prompt class="mt-4" />
                    @endauth
                </div>

                @if ($course->lecturers->isNotEmpty())
                <div class="{{ $card }} p-5">
                    <h2 class="font-bold text-gray-900">{{ trans_choice('{1} Lecturer|[2,*] Lecturers', $course->lecturers->count()) }}</h2>
                    @foreach ($course->lecturers as $lecturer)
                        {{-- A center's lecturer has a page inside the center; platform lecturers keep their own profile when approved. --}}
                        @php
                            $profile = $lecturer->lecturerProfile?->status === \App\Models\LecturerProfile::STATUS_APPROVED ? $lecturer->lecturerProfile : null;
                            $centerLecturer = $centerLecturers->get($lecturer->id);
                            $profileUrl = $centerLecturer ? route('centers.lecturers.show', [$course->center, $lecturer]) : ($profile ? route('lecturers.show', $lecturer) : null);
                            $bio = $centerLecturer?->pivot->bio ?: $profile?->biography;
                        @endphp
                        <div class="mt-3">
                            <{{ $profileUrl ? 'a' : 'div' }} @if ($profileUrl) href="{{ $profileUrl }}" wire:navigate @endif class="flex items-center gap-3 {{ $profileUrl ? 'hover:opacity-80' : '' }}">
                                @if ($profile?->photo_path)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($profile->photo_path) }}" alt="{{ $lecturer->name }}" class="h-12 w-12 rounded-full object-cover border-2 border-gray-900">
                                @else
                                    <div class="h-12 w-12 rounded-full bg-gray-100 border-2 border-gray-900 flex items-center justify-center text-gray-900 font-medium">{{ mb_substr($lecturer->name, 0, 1) }}</div>
                                @endif
                                <div>
                                    <div class="font-medium text-gray-900">{{ $lecturer->name }}</div>
                                    @if ($profile?->headline) <div class="text-sm text-gray-800">{{ $profile->headline }}</div> @endif
                                </div>
                            </{{ $profileUrl ? 'a' : 'div' }}>
                            @if ($bio)
                                <p class="mt-2 text-gray-800">{{ \Illuminate\Support\Str::limit($bio, 220) }}</p>
                            @endif
                            @if ($profileUrl)
                                <a href="{{ $profileUrl }}" wire:navigate class="mt-1 inline-block underline">{{ __('View profile') }}</a>
                            @endif
                        </div>
                    @endforeach
                </div>
                @endif
            </aside>
        </div>
    </div>
</x-public-layout>

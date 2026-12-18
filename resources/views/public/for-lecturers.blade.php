<x-public-layout :title="__('For Lecturers and Centers')" :description="__('Open your own training center on the platform, or join it as a lecturer.')">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    @php
        $whatsapp = preg_replace('/\D+/', '', (string) config('platform.whatsapp'));
    @endphp
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">{{ __('Teach with us, or run your own center') }}</h1>
        <p class="mt-4 text-lg text-gray-800 max-w-3xl">
            {{ __('Whether you want to focus on teaching or lead your own training center, the platform is ready: courses, payment, assessments and certificates.') }}
        </p>

        <div class="mt-10 grid grid-cols-1 md:grid-cols-2 gap-6">
            <section class="border-2 border-gray-900 rounded-lg bg-white p-6">
                <h2 class="text-2xl font-bold text-gray-900">{{ __('Open your own center') }}</h2>
                <p class="mt-2 text-lg text-gray-800">{{ __('Your own page on the platform, run by you.') }}</p>
                <ul class="mt-4 space-y-2 text-lg text-gray-900 list-disc ps-6">
                    <li>{{ __('A public page with your logo, your description and your courses.') }}</li>
                    <li>{{ __('You create, price and publish your courses, and add your own lecturers and staff.') }}</li>
                    <li>{{ __('Your students pay straight into your own bank account.') }}</li>
                    <li>{{ __('A join code of your own: students register with it and belong to your center.') }}</li>
                    <li>{{ __('Your data is separate: other centers never see your students or payments.') }}</li>
                    <li>{{ __('Emails to your students go out in your center\'s name.') }}</li>
                    <li>{{ __('Your center and its courses are shown on the main site, so new students can find you.') }}</li>
                    <li>{{ __('Download a copy of your data as an Excel file whenever you like.') }}</li>
                </ul>
                <p class="mt-4 text-lg text-gray-800">{{ __('Terms with the main center are agreed with you: nothing owed, an agreed percentage, or an annual license.') }}</p>
            </section>

            <section class="border-2 border-gray-900 rounded-lg bg-white p-6">
                <h2 class="text-2xl font-bold text-gray-900">{{ __('Join as a lecturer') }}</h2>
                <p class="mt-2 text-lg text-gray-800">{{ __('Teach, and leave the rest to the platform.') }}</p>
                <ul class="mt-4 space-y-2 text-lg text-gray-900 list-disc ps-6">
                    <li>{{ __('Apply once; your profile is reviewed and approved.') }}</li>
                    <li>{{ __('Create live and recorded courses, quizzes and assignments.') }}</li>
                    <li>{{ __('The platform brings the students, takes the payments and gives the support.') }}</li>
                    <li>{{ __('Follow your earnings and payouts from your own page.') }}</li>
                    <li>{{ __('See your students, their results, and message them from the course.') }}</li>
                </ul>
            </section>
        </div>

        <section class="mt-10 border-2 border-gray-900 rounded-lg bg-white p-6">
            <h2 class="text-2xl font-bold text-gray-900">{{ __('Which one suits you?') }}</h2>
            <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-6 text-lg text-gray-900">
                <p><strong>{{ __('You want to focus on teaching:') }}</strong> {{ __('join as a lecturer.') }}</p>
                <p><strong>{{ __('You have your own students and want to lead your brand and your money:') }}</strong> {{ __('open your own center.') }}</p>
            </div>
        </section>

        <section class="mt-10">
            <h2 class="text-2xl font-bold text-gray-900">{{ __('How to start') }}</h2>
            <ol class="mt-4 space-y-3 text-lg text-gray-900 list-decimal ps-6">
                <li>{{ __('Contact us and tell us which option you prefer.') }}@if ($whatsapp ?? false) <span dir="ltr">(WhatsApp: +{{ $whatsapp }})</span>@endif</li>
                <li>{{ __('For a center: we open it and send the administrator a temporary password to choose their own.') }}</li>
                <li>{{ __('Add your bank account, your logo and your first course.') }}</li>
                <li>{{ __('Share your center page and your join code with your students.') }}</li>
            </ol>
        </section>

        <div class="mt-10 flex flex-wrap gap-3">
            @if ($whatsapp)
                <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode(__('Hello, I would like to know about opening a center or joining as a lecturer.')) }}" target="_blank" rel="noopener noreferrer"
                    class="rounded-lg border-2 border-gray-900 px-6 py-3 text-lg font-semibold text-white" style="background:#15803d">{{ __('Contact us on WhatsApp') }}</a>
            @endif
            <a href="{{ route('contact') }}" wire:navigate class="rounded-lg border-2 border-gray-900 px-6 py-3 text-lg font-semibold text-white bg-gray-900">{{ __('Contact us') }}</a>
            @auth
                <a href="{{ route('lecturer-application') }}" wire:navigate class="rounded-lg border-2 border-gray-900 px-6 py-3 text-lg font-semibold bg-white">{{ __('Apply as a lecturer') }}</a>
            @else
                <a href="{{ route('register') }}" wire:navigate class="rounded-lg border-2 border-gray-900 px-6 py-3 text-lg font-semibold bg-white">{{ __('Create an account to apply') }}</a>
            @endauth
        </div>
    </div>
</x-public-layout>

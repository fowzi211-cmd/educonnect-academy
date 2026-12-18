@php
    $whatsapp = preg_replace('/\D+/', '', (string) config('platform.whatsapp'));
    $email = \App\Models\Setting::get('branding.contact_email');
    $phone = \App\Models\Setting::get('branding.contact_phone');
@endphp
<x-public-layout :title="$title" :description="__('Get in touch with the Dr. Nada Center team.')">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <h1 class="text-3xl font-bold text-gray-900">{{ __('Contact Us') }}</h1>
        <p class="mt-2 text-gray-600">{{ __("Have a question? Send us a message and we'll get back to you.") }}</p>

        @if ($whatsapp || $email || $phone)
            <div class="mt-8 grid gap-4 sm:grid-cols-3">
                @if ($whatsapp)
                    <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode(__('Hello, I have a question about Dr. Nada Center.')) }}" target="_blank" rel="noopener noreferrer"
                       class="block rounded-lg border-2 border-gray-900 p-4 hover:bg-gray-50 transition">
                        <span class="block text-sm font-semibold text-gray-900">{{ __('WhatsApp') }}</span>
                        <span class="block mt-1 text-lg font-bold text-gray-900" dir="ltr">+{{ $whatsapp }}</span>
                        <span class="block mt-1 text-sm text-gray-600">{{ __('The quickest way to reach us.') }}</span>
                    </a>
                @endif
                @if ($email)
                    <a href="mailto:{{ $email }}" class="block rounded-lg border-2 border-gray-900 p-4 hover:bg-gray-50 transition">
                        <span class="block text-sm font-semibold text-gray-900">{{ __('Email') }}</span>
                        <span class="block mt-1 text-lg font-bold text-gray-900 break-all" dir="ltr">{{ $email }}</span>
                    </a>
                @endif
                @if ($phone)
                    <a href="tel:{{ $phone }}" class="block rounded-lg border-2 border-gray-900 p-4 hover:bg-gray-50 transition">
                        <span class="block text-sm font-semibold text-gray-900">{{ __('Phone') }}</span>
                        <span class="block mt-1 text-lg font-bold text-gray-900" dir="ltr">{{ $phone }}</span>
                    </a>
                @endif
            </div>
        @endif

        <div class="mt-6 rounded-lg border border-gray-300 bg-gray-50 p-4 text-sm text-gray-700 space-y-1">
            <p>{{ __("A question about a training center's course? Contact that center first through its page; it is responsible for its own courses.") }}</p>
            <p>
                {{ __('Asking for a refund?') }}
                <a href="{{ route('refund-policy') }}" class="underline font-semibold">{{ __('Read the Refund and Cancellation Policy') }}</a>
                {{ __('and include your account email, the course name and your payment receipt.') }}
            </p>
        </div>

        <h2 class="mt-10 text-xl font-bold text-gray-900">{{ __('Send us a message') }}</h2>
        <div class="mt-4">
            <livewire:contact-form />
        </div>
    </div>
</x-public-layout>

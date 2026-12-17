<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ config('platform.locales.'.app()->getLocale().'.direction', 'ltr') }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ \App\Models\Setting::get('branding.platform_name', config('app.name')) }}</title>

        @include('partials.brand-colors')

        <!-- Scripts -->
        @include('partials.asset-tags')
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-50">
            <livewire:layout.navigation />

            @if (\App\Support\CenterContext::isActingAsCenter())
                <div class="border-b-2 border-gray-900 px-4 py-2 flex flex-wrap items-center justify-center gap-3" style="background:#fef3c7">
                    <span class="font-semibold">{{ __('You are working inside the center: :name', ['name' => \App\Models\Center::find(\App\Support\CenterContext::restrictedId())?->name]) }}</span>
                    <form method="POST" action="{{ route('center.leave') }}">
                        @csrf
                        <button type="submit" class="rounded-lg border-2 border-gray-900 px-3 py-1 font-semibold bg-white">{{ __('Leave the center') }}</button>
                    </form>
                </div>
            @endif

            <!-- Page Heading -->
            @if (isset($header))
                <header class="bg-white border-b border-gray-100">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
    </body>
</html>

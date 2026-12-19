<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

@php
    $user = auth()->user();

    $item = fn (string $label, string $route, ?string $pattern = null) => [
        'label' => __($label),
        'url' => route($route),
        'active' => request()->routeIs($pattern ?? $route),
    ];

    $education = $people = $payments = $administration = $help = [];

    // Inside a center, the menu shows that center only: pages that change the whole
    // website are hidden until the super administrator leaves it.
    $inCenter = \App\Support\CenterContext::isActingAsCenter();
    $platformCan = fn (string $permission) => ! $inCenter && $user->can($permission);

    if ($user->hasRole('student')) {
        $education[] = $item('My Learning', 'my-courses.index', 'my-courses.*');
        $education[] = $item('My Assessments', 'my-assessments.index', 'my-assessments.*');
        $education[] = $item('My Schedule', 'my-schedule.index', 'my-schedule.*');
        $education[] = $item('Join a Center', 'join-center');
        $education[] = $item('My Certificates', 'my-certificates.index', 'my-certificates.*');
        $payments[] = $item('My Subscriptions', 'my-subscriptions.index', 'my-subscriptions.*');
    }
    if ($user->can('manage own courses')) {
        $education[] = $item('My Courses', 'lecturer.courses.index', 'lecturer.courses.*');
        $payments[] = $item('My Earnings', 'lecturer.earnings');
    }
    if ($user->can('review courses')) {
        $education[] = $item('Course Reviews', 'admin.courses.index', 'admin.courses.*');
    }
    if ($platformCan('manage categories')) {
        $education[] = $item('Categories', 'admin.categories');
        $education[] = $item('Lecture Rooms', 'admin.lecture-rooms');
    }
    if ($user->lecturerProfile?->status !== \App\Models\LecturerProfile::STATUS_APPROVED) {
        $education[] = $item($user->can('manage own courses') ? 'Teaching Profile' : 'Become a Lecturer', 'lecturer-application');
    }

    if ($platformCan('manage users')) {
        $people[] = $item('Users', 'admin.users.index');
    }
    if (\App\Support\CenterContext::restrictedId()) {
        $people[] = $item('Center Members', 'center.members');
        $administration[] = $item('Center Settings', 'center.settings');
        $payments[] = $item('Lecturer Payouts', 'center.payouts');
    }
    if ($platformCan('manage lecturer applications')) {
        $people[] = $item('Lecturer Applications', 'admin.lecturer-applications.index', 'admin.lecturer-applications.*');
    }
    if ($user->can('manage enrolments')) {
        $people[] = $item('Enrolments', 'admin.enrolments');
    }

    if ($user->can('manage finances')) {
        $payments[] = $item('Finance', 'admin.finance.transactions', 'admin.finance.*');
    }

    if ($platformCan('manage content')) {
        $administration[] = [
            'label' => __('Content'),
            'url' => route('admin.pages'),
            'active' => request()->routeIs('admin.pages') || request()->routeIs('admin.faqs'),
        ];
    }
    if ($user->can('manage certificates')) {
        $administration[] = $item('Certificates', 'admin.certificates');
    }
    if ($platformCan('view reports')) {
        $administration[] = $item('Reports', 'admin.reports');
    }
    if ($platformCan('view audit logs')) {
        $administration[] = $item('Audit Logs', 'admin.audit-logs');
    }
    if ($platformCan('manage centers')) {
        $administration[] = $item('Training Centers', 'admin.centers');
    }
    if ($platformCan('manage settings')) {
        $administration[] = $item('Settings', 'admin.settings');
    }

    $help[] = $item('Support', 'support-tickets.index', 'support-tickets.*');
    if ($platformCan('manage support tickets')) {
        $help[] = $item('Support Tickets', 'admin.support-tickets.index', 'admin.support-tickets.*');
    }

    $menu = [
        ['label' => __('Dashboard'), 'color' => 'blue', 'items' => [$item('Dashboard', 'dashboard')]],
        ['label' => __('Home'), 'color' => 'teal', 'items' => [$item('Home', 'home')]],
        ['label' => __('Education'), 'color' => 'green', 'items' => $education],
        ['label' => __('People'), 'color' => 'purple', 'items' => $people],
        ['label' => __('Payments'), 'color' => 'amber', 'items' => $payments],
        ['label' => __('Administration'), 'color' => 'red', 'items' => $administration],
        ['label' => __('Help'), 'color' => 'pink', 'items' => $help],
    ];
@endphp

<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Top row: logo, personal-details menu, hamburger (mobile only) -->
        <div class="flex justify-between items-center h-16">
            <!-- Logo -->
            <div class="shrink-0 flex items-center">
                <a href="{{ route('dashboard') }}" wire:navigate>
                    <img src="{{ \App\Models\Setting::logoUrl() }}" alt="{{ \App\Models\Setting::get('branding.platform_name', config('app.name')) }}" class="block h-12 w-auto object-contain">
                </a>
            </div>

            <!-- Global search -->
            <div class="hidden sm:block flex-1 max-w-md mx-6">
                <livewire:global-search key="desktop-search" />
            </div>

            <!-- Personal details / profile menu -->
            <div class="hidden sm:flex sm:items-center gap-2">
                <livewire:notification-bell />

                <x-language-switcher />

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-600 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile')" wire:navigate>
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <button wire:click="logout" class="w-full text-start">
                            <x-dropdown-link>
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </button>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-500 hover:text-gray-600 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-600 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Second row: grouped navigation; each group opens its own submenu -->
        <div class="hidden sm:flex sm:flex-wrap sm:items-center gap-3 pb-3">
            @foreach ($menu as $group)
                <x-menu-group :label="$group['label']" :color="$group['color']" :items="$group['items']" />
            @endforeach
        </div>
    </div>

    <!-- Responsive Navigation Menu (mobile only) -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="px-3 pt-3">
            <livewire:global-search key="mobile-search" />
        </div>

        <div class="px-3 pt-3 pb-3 space-y-2">
            @foreach ($menu as $group)
                <x-menu-group :label="$group['label']" :color="$group['color']" :items="$group['items']" :stacked="true" />
            @endforeach
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div class="font-medium text-sm text-gray-600">{{ auth()->user()->email }}</div>
            </div>

            <div class="px-4 pt-3 flex items-center gap-2">
                <livewire:notification-bell />
                <x-language-switcher />
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile')" wire:navigate>
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <button wire:click="logout" class="w-full text-start">
                    <x-responsive-nav-link>
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </button>
            </div>
        </div>
    </div>
</nav>

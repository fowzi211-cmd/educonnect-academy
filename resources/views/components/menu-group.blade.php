@props(['label', 'color' => 'blue', 'items' => [], 'stacked' => false])

@php
    $items = array_values($items);
    $active = collect($items)->contains('active', true);
@endphp

@if (count($items) === 1)
    <a href="{{ $items[0]['url'] }}" wire:navigate
       class="menu-btn menu-{{ $color }} {{ $active ? 'menu-active' : '' }} {{ $stacked ? 'w-full' : '' }}">
        {{ $items[0]['label'] }}
    </a>
@elseif (count($items) > 1)
    <div class="relative {{ $stacked ? 'w-full' : '' }}" x-data="{ show: false }"
         @click.outside="show = false" @keydown.escape.window="show = false">
        <button type="button" @click="show = ! show" :aria-expanded="show"
                class="menu-btn menu-{{ $color }} {{ $active ? 'menu-active' : '' }} {{ $stacked ? 'w-full' : '' }}">
            {{ $label }}
            <span aria-hidden="true" class="ms-1.5">&#9662;</span>
        </button>

        <div x-show="show" x-cloak
             class="menu-panel {{ $stacked ? 'mt-2' : 'absolute start-0 z-50 mt-2 w-56' }}">
            @foreach ($items as $item)
                <a href="{{ $item['url'] }}" wire:navigate @click="show = false"
                   class="menu-item menu-{{ $color }} {{ $item['active'] ? 'menu-active' : '' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>
    </div>
@endif

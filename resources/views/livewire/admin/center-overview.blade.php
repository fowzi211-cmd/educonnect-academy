<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Centers overview') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ route('admin.centers') }}" class="underline">{{ __('Back to centers') }}</a>
                <select wire:model.live="period" class="rounded-md shadow-sm">
                    <option value="month">{{ __('This month') }}</option>
                    <option value="year">{{ __('This year') }}</option>
                    <option value="all">{{ __('Since the start') }}</option>
                </select>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="text-lg text-gray-800">{{ __('Training centers') }}</div>
                    <div class="text-2xl font-semibold">{{ collect($rows)->where('center.is_mother', false)->count() }}</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="text-lg text-gray-800">{{ __('Net revenue, all centers') }}</div>
                    <div class="text-2xl font-semibold" dir="ltr">{{ \App\Support\Money::format($totals) }}</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="text-lg text-gray-800">{{ __('Share still owed to the main center') }}</div>
                    <div class="text-2xl font-semibold" dir="ltr">
                        {{ \App\Support\Money::format(collect($rows)->pluck('balance')->reduce(function ($carry, $b) { foreach ($b as $cur => $v) { $carry[$cur] = ($carry[$cur] ?? 0) + $v; } return $carry; }, [])) }}
                    </div>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-lg">
                    <thead class="bg-gray-50">
                        <tr>
                            @foreach ([__('Center'), __('Members'), __('Students'), __('Lecturers'), __('Published courses'), __('Net revenue'), __('Terms'), __('Share due'), __('Still owed')] as $heading)
                                <th class="px-4 py-2 text-start font-medium">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr class="border-t">
                                <td class="px-4 py-3 font-medium">
                                    @if ($row['center']->is_mother) {{ $row['center']->name }} ({{ __('Mother center') }})
                                    @else <a href="{{ route('admin.centers.terms', $row['center']) }}" class="underline">{{ $row['center']->name }}</a>
                                    @endif
                                    @unless ($row['center']->is_active) <span class="text-red-700 text-sm">({{ __('Suspended') }})</span> @endunless
                                    @if ($row['license'] === 'expired') <span class="text-red-700 text-sm">({{ __('License ended') }})</span>
                                    @elseif ($row['license'] === 'expiring') <span class="text-amber-700 text-sm">({{ __('License ending soon') }})</span> @endif
                                </td>
                                <td class="px-4 py-3">{{ $row['people'] }}</td>
                                <td class="px-4 py-3">{{ $row['students'] }}</td>
                                <td class="px-4 py-3">{{ $row['lecturers'] }}</td>
                                <td class="px-4 py-3">{{ $row['courses'] }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ $row['net'] ? \App\Support\Money::format($row['net']) : '—' }}</td>
                                <td class="px-4 py-3">{{ $row['terms'] }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ $row['due'] ? \App\Support\Money::format($row['due']) : '—' }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ $row['balance'] ? \App\Support\Money::format($row['balance']) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($currency)
                <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                    <div class="flex flex-wrap items-center gap-4">
                        <h3 class="font-medium text-gray-900">{{ __('Net revenue by center') }}</h3>
                        <select wire:model.live="currency" class="rounded-md shadow-sm" dir="ltr">
                            @foreach ($currencies as $code) <option value="{{ $code }}">{{ $code }}</option> @endforeach
                        </select>
                    </div>
                    @foreach ($rows as $row)
                        @php $value = $row['net'][$currency] ?? 0; @endphp
                        <div class="flex items-center gap-3" wire:key="bar-{{ $row['center']->id }}">
                            <div class="w-40 shrink-0 truncate">{{ $row['center']->name }}</div>
                            <div class="flex-1 border border-gray-900 rounded h-6 bg-white">
                                <div class="h-full rounded-s" style="width: {{ $max > 0 ? round($value / $max * 100) : 0 }}%; background:#1d4ed8"></div>
                            </div>
                            <div class="w-40 shrink-0 text-end" dir="ltr">{{ number_format($value, 2) }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

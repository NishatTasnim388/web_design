{{--
    A thin progress bar with the percentage, e.g. 40%.
    Use:  <x-progress-bar :value="$task->progress" />
--}}
@props(['value'])

@php
    $value = max(0, min(100, (int) $value));
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-3']) }}>
    <div class="h-2 flex-1 overflow-hidden rounded-full bg-brand-100" role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="100">
        {{-- style="width: 40%": the only inline style, because the width comes from the data --}}
        <div class="h-full rounded-full {{ $value == 100 ? 'bg-green-500' : 'bg-brand-500' }}" style="width: {{ $value }}%"></div>
    </div>
    <span class="w-10 text-right text-xs font-semibold text-gray-600">{{ $value }}%</span>
</div>

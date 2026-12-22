{{--
    A heading inside a page: icon and title on one line, an optional count, and a short line under it.
    Use:  <x-block-title icon="globe" title="Live websites" :count="10" subtitle="Open any of them and try it yourself." />
--}}
@props(['icon', 'title', 'count' => null, 'subtitle' => null])

<div {{ $attributes->merge(['class' => 'mb-6 flex items-center gap-3']) }}>
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-100"><x-icon :name="$icon" class="h-5 w-5" /></span>
    <div class="min-w-0">
        <h2 class="flex items-center gap-2 text-xl font-bold tracking-tight text-gray-900 sm:text-2xl">
            {{ $title }}
            @if ($count !== null)
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-sm font-semibold text-gray-600">{{ $count }}</span>
            @endif
        </h2>
        @if ($subtitle)
            <p class="text-sm text-gray-500 sm:text-base">{{ $subtitle }}</p>
        @endif
    </div>
</div>

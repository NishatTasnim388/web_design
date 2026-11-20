{{--
    One "label: value" pair, e.g. Price: 20,000 BDT. Put it inside a <dl> list.
    Use:  <x-info-item label="Price" :value="$text" />
--}}
@props(['label', 'value'])

<div>
    <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">{{ $label }}</dt>
    {{-- A little smaller on a phone (text-sm), normal from "sm" screens up --}}
    <dd class="mt-1 text-sm font-semibold text-gray-900 sm:text-base">{{ $value }}</dd>
</div>

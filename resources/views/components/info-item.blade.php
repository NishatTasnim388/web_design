{{--
    One "label: value" pair, e.g. Price: 20,000 BDT. Put it inside a <dl> list.
    Use:  <x-info-item label="Price" :value="$text" />
--}}
@props(['label', 'value'])

<div>
    <dt class="text-sm text-gray-500">{{ $label }}</dt>
    <dd class="font-medium text-gray-800">{{ $value }}</dd>
</div>

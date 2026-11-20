{{--
    Like x-form-input, but for long text (several lines). "hint" is a small help text under the label.
    Use:  <x-form-textarea label="Requirements" name="requirements" rows="6" hint="..." />
--}}
@props(['label', 'name', 'hint' => null, 'rows' => 4])

<div class="mb-4">
    <label for="{{ $name }}" class="mb-1 block text-sm font-medium text-gray-700">{{ $label }}</label>

    @if ($hint)
        <p class="mb-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif

    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}"
        class="w-full rounded-md border px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 {{ $errors->has($name) ? 'border-red-500' : 'border-gray-300' }}">{{ old($name) }}</textarea>

    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

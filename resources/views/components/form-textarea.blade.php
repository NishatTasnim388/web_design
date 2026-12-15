{{--
    Like x-form-input, but for long text (several lines). "hint" is a small help text under the label.
    Use:  <x-form-textarea label="Requirements" name="requirements" rows="6" hint="..." />
--}}
@props(['label', 'name', 'hint' => null, 'rows' => 4, 'value' => null])

<div class="mb-5">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>

    @if ($hint)
        <p class="-mt-0.5 mb-2 text-xs text-gray-500">{{ $hint }}</p>
    @endif

    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}"
        class="form-field {{ $errors->has($name) ? 'border-red-400 bg-red-50/40' : 'border-gray-300' }}">{{ old($name, $value) }}</textarea>

    @error($name)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>

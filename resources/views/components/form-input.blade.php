{{--
    A labelled input with its error message underneath. Used in every form.
    Use:  <x-form-input label="Email" name="email" type="email" />

    old($name)      = what the user typed before, if the form came back with an error
    @error($name)   = the error message Laravel's validation gave for this field
    $attributes     = any extra attributes, e.g. placeholder="01712345678"
--}}
@props(['label', 'name', 'type' => 'text', 'value' => null])
{{-- value = the starting value on an edit form, e.g. :value="$task->title" (old() wins after an error) --}}

<div class="mb-5">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type != 'password') value="{{ old($name, $value) }}" @endif
        {{ $attributes->merge(['class' => 'form-field ' . ($errors->has($name) ? 'border-red-400 bg-red-50/40' : 'border-gray-300')]) }}
    >

    @error($name)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>

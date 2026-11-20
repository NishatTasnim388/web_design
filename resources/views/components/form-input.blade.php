{{--
    A labelled input with its error message underneath. Used in every form.
    Use:  <x-form-input label="Email" name="email" type="email" />

    old($name)      = what the user typed before, if the form came back with an error
    @error($name)   = the error message Laravel's validation gave for this field
    $attributes     = any extra attributes, e.g. placeholder="01712345678"
--}}
@props(['label', 'name', 'type' => 'text'])

<div class="mb-4">
    <label for="{{ $name }}" class="mb-1 block text-sm font-medium text-gray-700">{{ $label }}</label>

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type != 'password') value="{{ old($name) }}" @endif
        {{ $attributes->merge(['class' => 'w-full rounded-md border px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 ' . ($errors->has($name) ? 'border-red-500' : 'border-gray-300')]) }}
    >

    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

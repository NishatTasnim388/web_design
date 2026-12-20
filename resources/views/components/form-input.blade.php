{{--
    A labelled input with its error message underneath. Used in every form.
    Use:  <x-form-input label="Email" name="email" type="email" />

    old($name)      = what the user typed before, if the form came back with an error
    @error($name)   = the error message Laravel's validation gave for this field
    $attributes     = any extra attributes, e.g. placeholder="01712345678"

    A password box gets a "Show / Hide" button, so the person can see what he or she typed.
    generate        = (password boxes only) also a "Generate" button: it fills in a strong random password and shows it,
                      so the admin can copy it and tell it to the team member. Use:  <x-form-input type="password" generate ... />
--}}
@props(['label', 'name', 'type' => 'text', 'value' => null, 'generate' => false])
{{-- value = the starting value on an edit form, e.g. :value="$task->title" (old() wins after an error) --}}

<div class="mb-5">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>

    @if ($type == 'password')
        <div class="relative">
            <input
                id="{{ $name }}"
                name="{{ $name }}"
                type="password"
                {{ $attributes->merge(['class' => 'form-field pr-24 ' . ($errors->has($name) ? 'border-red-400 bg-red-50/40' : 'border-gray-300')]) }}
            >
            {{-- Show / Hide: switches the box between dots and the real text --}}
            <button type="button" class="absolute inset-y-0 right-0 cursor-pointer px-4 text-xs font-semibold text-brand-600 hover:text-brand-800"
                    onclick="var i = document.getElementById('{{ $name }}'); var show = i.type == 'password'; i.type = show ? 'text' : 'password'; this.textContent = show ? 'Hide' : 'Show';">Show</button>
        </div>

        @if ($generate)
            {{-- Generate: 12 characters, letters and numbers (at least one of each), made by the browser's secure random generator --}}
            <button type="button" class="mt-2 cursor-pointer text-xs font-semibold text-brand-600 hover:text-brand-800"
                    onclick="var letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ', digits = '23456789', all = letters + digits, p = '', r = new Uint32Array(12); crypto.getRandomValues(r); for (var n = 0; n < 12; n++) { p += all[r[n] % all.length]; } p = letters[r[0] % letters.length] + digits[r[1] % digits.length] + p.slice(2); var i = document.getElementById('{{ $name }}'); i.value = p; i.type = 'text'; i.parentElement.querySelector('button').textContent = 'Hide';">
                Generate a strong password
            </button>
        @endif
    @else
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            {{ $attributes->merge(['class' => 'form-field ' . ($errors->has($name) ? 'border-red-400 bg-red-50/40' : 'border-gray-300')]) }}
        >
    @endif

    @error($name)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>

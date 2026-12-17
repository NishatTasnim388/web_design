{{--
    A box to choose files (click it or drag files onto it). The ids are the ones app.js looks for,
    so it also lists the chosen files and warns about a wrong type or a file over 10 MB.
    Use:  <x-file-drop label="Files (optional)" hint="A PDF brief, a design or pictures. Up to 5 files, 10 MB each." />
    The form needs enctype="multipart/form-data". The files arrive as "attachments" (a list).
--}}
@props(['label' => 'Files', 'hint' => null])

@php
    $fileError = $errors->first('attachments') ?: $errors->first('attachments.*');
@endphp

<div class="mb-5">
    <label for="attachments" class="form-label">{{ $label }}</label>
    @if ($hint)
        <p class="-mt-0.5 mb-2 text-xs text-gray-500">{{ $hint }}</p>
    @endif

    <label for="attachments" id="attachments-drop"
           class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed bg-white px-4 py-5 text-center transition hover:border-brand-400 hover:bg-brand-50/40 {{ $fileError ? 'border-red-300 bg-red-50/40' : 'border-gray-300' }}">
        <span id="attachments-icon" class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 text-brand-700"><x-icon name="plus" /></span>
        <span id="attachments-title" class="text-sm font-semibold text-gray-700">Choose files or drag them here</span>
        <span id="attachments-names" class="text-xs text-gray-400">No file chosen</span>
    </label>
    <input id="attachments" name="attachments[]" type="file" multiple class="sr-only"
           accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.webp">

    <p id="attachments-warning" class="form-error hidden"></p>
    <ul id="attachments-list" class="mt-3 space-y-2"></ul>

    @if ($fileError)
        <p class="form-error">{{ $fileError }}</p>
    @endif
    @if ($errors->any())
        <p class="mt-1.5 text-xs text-amber-700">If you had chosen files, please choose them again.</p>
    @endif
</div>

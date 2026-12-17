{{--
    A button that opens a nice confirm box in the middle of the page (instead of the browser's "localhost says" popup).
    "Confirm" sends the form (POST), "Cancel" or a click outside closes the box.
    Use:
        <x-confirm-button :action="route('admin.payments.confirm', $payment)" label="Confirm cash received"
                          title="Confirm cash payment" message="Did you receive 9,000 BDT in cash?" confirm="Yes, I received it" />
    It uses the HTML <dialog> element, so it needs no extra library.
--}}
@props(['action', 'label', 'title', 'message', 'confirm' => 'Confirm', 'icon' => 'check'])

@php $dialogId = 'confirm-'.uniqid(); @endphp

<button type="button" class="btn btn-primary" onclick="document.getElementById('{{ $dialogId }}').showModal()">
    <x-icon :name="$icon" class="h-4 w-4" /> {{ $label }}
</button>

{{-- Clicking the dark area outside the box (the dialog itself) closes it --}}
<dialog id="{{ $dialogId }}"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border-0 bg-white p-0 shadow-2xl backdrop:bg-ink/60 backdrop:backdrop-blur-sm"
        onclick="if (event.target === this) this.close()">
    <form method="POST" action="{{ $action }}" class="p-6 sm:p-7">
        @csrf
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-600"><x-icon :name="$icon" class="h-6 w-6" /></span>
        <h2 class="font-display mt-4 text-xl font-bold text-gray-900">{{ $title }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-gray-600">{{ $message }}</p>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Cancel</button>
            <button type="submit" class="btn btn-primary">{{ $confirm }}</button>
        </div>
    </form>
</dialog>

{{--
    The to-do list at the top of a dashboard (built by App\Support\NextSteps).
    Use:  <x-next-steps :steps="$nextSteps" empty="Nothing waits for you right now." />
--}}
@props(['steps', 'title' => 'What to do now', 'empty' => 'Nothing waits for you right now.'])

<div class="card mb-8 border-t-4 {{ $steps->isEmpty() ? 'border-t-emerald-400' : 'border-t-amber-400' }} p-5 sm:p-6">
    <h2 class="flex items-center gap-2 font-semibold text-gray-900">
        {{ $title }}
        @if ($steps->isNotEmpty())
            <span class="rounded-full bg-red-500 px-2 py-0.5 text-xs font-bold text-white">{{ $steps->count() }}</span>
        @endif
    </h2>

    @if ($steps->isEmpty())
        <p class="mt-2 flex items-center gap-2 text-sm text-gray-500"><x-icon name="check-circle" class="h-5 w-5 text-emerald-500" /> {{ $empty }}</p>
    @else
        <ul class="mt-3 max-h-96 divide-y divide-line overflow-y-auto overflow-x-hidden sm:px-2 sm:-mx-2">
            @foreach ($steps as $step)
                <li>
                    <a href="{{ $step['link'] }}" class="group flex items-center gap-3 py-3 hover:bg-soft sm:-mx-2 sm:rounded-lg sm:px-2">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700"><x-icon :name="$step['icon']" class="h-5 w-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold text-gray-900">{{ $step['text'] }}</span>
                            <span class="block truncate text-sm text-gray-500">{{ $step['detail'] }}</span>
                        </span>
                        <span class="btn btn-primary hidden shrink-0 px-3 py-1.5 text-xs sm:inline-flex">{{ $step['button'] }} <x-icon name="arrow-right" class="h-3.5 w-3.5" /></span>
                        <x-icon name="arrow-right" class="h-4 w-4 shrink-0 text-gray-400 sm:hidden" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>

{{--
    The live websites we built.
    Use:  <x-live-websites :featured="$featured" />                  group by group (Portfolio page)
          <x-live-websites :featured="$featured" :grouped="false" />  one grid without headings (home page)
    $featured = services that have a demo_url. demo_category is the group heading.
--}}
@props(['featured', 'grouped' => true])

@if (! $grouped)
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($featured as $service)
            <x-work-card :service="$service" />
        @endforeach
    </div>
@else
    @foreach ($featured->groupBy(fn ($service) => $service->demo_category ?: 'More work') as $category => $services)
        <h3 class="mb-4 mt-8 flex items-center gap-2 text-base font-semibold text-gray-700 first:mt-0">
            {{ $category }}
            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-500">{{ $services->count() }}</span>
        </h3>
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($services as $service)
                <x-work-card :service="$service" />
            @endforeach
        </div>
    @endforeach
@endif

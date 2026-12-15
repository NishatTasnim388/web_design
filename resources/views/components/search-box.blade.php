{{--
    A search box that filters the list while you type (no need to press Search).
    Use:  <x-search-box :action="route('admin.orders.index')" :q="$q" placeholder="Search..." :keep="['status' => $status]" />
    keep = the other filters that stay when the user searches (they become hidden fields).
    The page must wrap the list in <div id="live-results"> ... </div>: resources/js/app.js replaces only that part.
    Without JavaScript the Search button still works (normal form).
--}}
@props(['action', 'q' => '', 'placeholder' => 'Search...', 'keep' => []])

<form method="GET" action="{{ $action }}" data-live-search class="flex items-center gap-2">
    @foreach ($keep as $name => $value)
        @if ($value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endif
    @endforeach
    <input type="search" name="q" value="{{ $q }}" maxlength="60" placeholder="{{ $placeholder }}" autocomplete="off"
           class="form-field w-56 border-gray-300 py-2 sm:w-64">
    <button type="submit" class="btn btn-outline px-3 py-2 text-sm">Search</button>
    <button type="button" data-live-clear class="text-sm text-gray-500 hover:text-gray-700 {{ $q ? '' : 'hidden' }}">Clear</button>
</form>

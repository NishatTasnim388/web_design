{{--
    A search box (a GET form: the words go into the address as ?q=...).
    Use:  <x-search-box :action="route('admin.orders.index')" :q="$q" placeholder="Search..." :keep="['status' => $status]" />
    keep = the other filters that stay when the user searches (they become hidden fields).
--}}
@props(['action', 'q' => '', 'placeholder' => 'Search...', 'keep' => []])

<form method="GET" action="{{ $action }}" class="flex items-center gap-2">
    @foreach ($keep as $name => $value)
        @if ($value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endif
    @endforeach
    <input type="search" name="q" value="{{ $q }}" maxlength="60" placeholder="{{ $placeholder }}"
           class="form-field w-56 border-gray-300 py-2 sm:w-64">
    <button type="submit" class="btn btn-outline px-3 py-2 text-sm">Search</button>
    @if ($q)
        <a href="{{ $action }}{{ count(array_filter($keep)) ? '?' . http_build_query(array_filter($keep)) : '' }}" class="text-sm text-gray-500 hover:text-gray-700">Clear</a>
    @endif
</form>

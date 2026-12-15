{{-- Company details: GET /admin/settings (Admin\SettingController@edit) --}}
@extends('layouts.dashboard')

@section('title', 'Company details')

@section('content')
    <div class="mb-6">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="globe" color="sky" /> <span class="min-w-0">Company details</span></h1>
        <p class="page-subtitle">Shown in the footer and on the Contact page.</p>
    </div>

    <div class="card max-w-2xl p-6">
        <form method="POST" action="{{ route('admin.settings.update') }}" novalidate>
            @csrf
            @foreach ($fields as $key => $label)
                <x-form-input :label="$label" :name="$key" :value="config('company.'.$key)" />
            @endforeach
            <button type="submit" class="btn btn-primary">Save</button>
        </form>
    </div>
@endsection
